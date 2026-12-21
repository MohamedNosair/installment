@php
    $shopName = $customer->branch->name ?? $customer->user->shop_name ?? 'ورشة';
    $shopPhone = $customer->branch->phone ?? $customer->user->phone ?? null;
    $shopAddress = $customer->branch->address ?? $customer->user->address ?? null;

    $today = now('Africa/Cairo');
    $settled = $totalRemaining <= 0 && $invoices->isNotEmpty();
    $paidPct = $totalInvoices > 0 ? min(round($totalPaid / $totalInvoices * 100), 100) : 0;
    $lateCount = $upcoming->filter(fn ($i) => $i->status === 'overdue' || $i->due_date->lt($today->copy()->startOfDay()))->count();

    // Inside the LTR .num spans, flip back to RTL so "ج.م" sits after the number the Arabic way.
    $money = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="rtl" style="unicode-bidi: isolate">' . e(money($v)) . '</span>');

    // The shop owner opening their own customer's statement gets "send to customer" tools.
    $isOwner = auth()->check() && auth()->id() === $customer->user_id;
    $waNumber = whatsapp_number($customer->phone);
    $waText = "أهلاً {$customer->name}،\n"
        . "مرفق كشف حسابك من {$shopName} لحد " . $today->format('Y-m-d') . ".\n"
        . "إجمالي الفواتير: " . money($totalInvoices) . "\n"
        . "المدفوع: " . money($totalPaid) . "\n"
        . "المتبقي: " . money($totalRemaining) . "\n\n"
        . "تقدر تشوف الكشف أونلاين من هنا:\n" . url()->current();
    $imageName = 'كشف-حساب-' . str_replace(' ', '-', $customer->name) . '-' . $today->format('Y-m-d') . '.png';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>كشف حساب {{ $customer->name }} · {{ $shopName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link crossorigin="anonymous" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link crossorigin="anonymous" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.document.styles')
    <style>
        .ledger .debit { color: var(--ink); }
        .ledger .credit { color: var(--good); }
        .ledger .bal { color: var(--ink); font-weight: 600; }
        .ledger tfoot td, .schedule tfoot td { padding: 12px; font-weight: 700; color: var(--ink); background: var(--soft); border-top: 1px solid var(--line); }
        .muted { color: var(--muted); }
        .small { font-size: 12px; }
        .empty-row { text-align: center; color: var(--muted); padding: 20px !important; }
    </style>
</head>
<body>
    @include('partials.document.toolbar', [
        'hint' => 'كشف حساب إلكتروني صادر من ' . $shopName,
        'customerName' => $customer->name,
        'docLabel' => 'صورة كشف الحساب',
    ])

    <main class="paper">
        <div class="accent"></div>
        <div class="inner">

            <header class="head">
                <div class="shop">
                    <div class="monogram">{{ mb_substr($shopName, 0, 1) }}</div>
                    <div>
                        <h1>{{ $shopName }}</h1>
                        @if($shopAddress)<div class="meta"><i class="bi bi-geo-alt"></i>{{ $shopAddress }}</div>@endif
                        @if($shopPhone)<div class="meta"><i class="bi bi-telephone"></i><span class="num">{{ $shopPhone }}</span></div>@endif
                    </div>
                </div>
                <div class="doc">
                    <div class="title">كشف حساب</div>
                    <div class="no">لحد <span class="num">{{ $today->format('Y-m-d') }}</span></div>
                    @if($invoices->isEmpty())
                        <span class="pill pill-cancelled"><i class="bi bi-dash-circle"></i> مفيش فواتير</span>
                    @elseif($settled)
                        <span class="pill pill-paid"><i class="bi bi-check-circle-fill"></i> الحساب مسدد بالكامل</span>
                    @else
                        <span class="pill pill-open"><i class="bi bi-hourglass-split"></i> عليه {{ money($totalRemaining) }}</span>
                    @endif
                </div>
            </header>

            <section class="parties">
                <div class="party">
                    <div class="label">العميل</div>
                    <div class="value">{{ $customer->name }}</div>
                    @if($customer->phone)<div class="sub"><i class="bi bi-telephone"></i> <span class="num">{{ $customer->phone }}</span></div>@endif
                    @if($customer->address)<div class="sub"><i class="bi bi-geo-alt"></i> {{ $customer->address }}</div>@endif
                    @if($customer->email)<div class="sub"><i class="bi bi-envelope"></i> <span class="num">{{ $customer->email }}</span></div>@endif
                </div>
                <div class="party">
                    <div class="label">فترة الكشف</div>
                    @if($invoices->isNotEmpty())
                        <div class="value">{{ $invoices->first()->invoice_date->locale('ar')->translatedFormat('j F Y') }}</div>
                        <div class="sub">لحد {{ $today->locale('ar')->translatedFormat('j F Y') }}</div>
                    @else
                        <div class="value">-</div>
                    @endif
                </div>
                <div class="party">
                    <div class="label">الفواتير والأقساط</div>
                    <div class="value">{{ $invoices->count() }} {{ $invoices->count() === 1 ? 'فاتورة' : 'فواتير' }}</div>
                    <div class="sub">
                        {{ $upcoming->count() }} قسط لسه مستحق
                        @if($lateCount)<span style="color: var(--bad)">· {{ $lateCount }} متأخر</span>@endif
                    </div>
                </div>
            </section>

            {{-- Summary --}}
            <section class="bottom" style="margin-top: 0">
                <div>
                    @if($totalInvoices > 0)
                        @php
                            $r = 42; $c = 2 * M_PI * $r;
                            $gap = ($totalPaid > 0 && $totalRemaining > 0) ? 3 : 0;
                            $paidLen = max($c * min($totalPaid, $totalInvoices) / $totalInvoices - $gap, 0);
                            $remLen = max($c * $totalRemaining / $totalInvoices - $gap, 0);
                        @endphp
                        <div class="mini-chart">
                            <svg viewBox="0 0 100 100" class="donut" role="img" aria-label="اتدفع {{ $paidPct }}% من إجمالي الفواتير">
                                <circle cx="50" cy="50" r="{{ $r }}" fill="none" stroke="#eef0f4" stroke-width="12"/>
                                @if($paidLen > 0)
                                    <circle cx="50" cy="50" r="{{ $r }}" fill="none" stroke="#2f54eb" stroke-width="12"
                                            stroke-dasharray="{{ round($paidLen, 2) }} {{ round($c, 2) }}" transform="rotate(-90 50 50)"/>
                                @endif
                                @if($remLen > 0)
                                    <circle cx="50" cy="50" r="{{ $r }}" fill="none" stroke="#f47230" stroke-width="12"
                                            stroke-dasharray="{{ round($remLen, 2) }} {{ round($c, 2) }}"
                                            stroke-dashoffset="{{ round(-($paidLen + $gap), 2) }}" transform="rotate(-90 50 50)"/>
                                @endif
                                <text x="50" y="49" text-anchor="middle" class="donut-pct">{{ $paidPct }}%</text>
                                <text x="50" y="63" text-anchor="middle" class="donut-cap">مدفوع</text>
                            </svg>
                            <div class="mini-legend">
                                <div class="label">ملخص الحساب</div>
                                <div class="lg-row"><span><i class="sw" style="background:#2f54eb"></i> المدفوع</span><span class="num">{{ $money($totalPaid) }}</span></div>
                                <div class="lg-row"><span><i class="sw" style="background:#f47230"></i> المتبقي</span><span class="num">{{ $money($totalRemaining) }}</span></div>
                                <div class="lg-row lg-total"><span>إجمالي الفواتير</span><span class="num">{{ $money($totalInvoices) }}</span></div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="totals">
                    <div class="row"><span>إجمالي الفواتير</span><span class="num">{{ $money($totalInvoices) }}</span></div>
                    <div class="row"><span>إجمالي المدفوع</span><span class="num">{{ $money($totalPaid) }}</span></div>
                    <div class="row grand"><span>المتبقي على الحساب</span><span class="num">{{ $money($totalRemaining) }}</span></div>
                </div>
            </section>

            {{-- Invoices --}}
            <div class="section-title"><h2>الفواتير</h2><span class="label">{{ $invoices->count() }}</span></div>
            <table class="items">
                <thead>
                    <tr>
                        <th>الفاتورة</th>
                        <th class="c hide-sm">التاريخ</th>
                        <th class="c">القيمة</th>
                        <th class="c hide-sm">المدفوع</th>
                        <th class="e">المتبقي</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        @php $invPaid = $inv->down_payment + $inv->installments->sum('paid_amount'); @endphp
                        <tr>
                            <td class="name">
                                <span class="num">{{ $inv->invoice_number }}</span>
                                @if($inv->status === 'paid')
                                    <span class="tag tag-paid"><i class="bi bi-check-lg"></i> مدفوعة</span>
                                @endif
                                <div class="muted small">{{ $inv->items->pluck('product_name')->join('، ') }}</div>
                            </td>
                            <td class="c hide-sm"><span class="num">{{ $inv->invoice_date->format('Y-m-d') }}</span></td>
                            <td class="c"><span class="num">{{ $money($inv->subtotal) }}</span></td>
                            <td class="c hide-sm"><span class="num">{{ $money($invPaid) }}</span></td>
                            <td class="e"><span class="num">{{ $money(max($inv->subtotal - $invPaid, 0)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-row">لسه مفيش فواتير</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Ledger --}}
            @if($ledger->isNotEmpty())
                <div class="section-title"><h2>حركة الحساب</h2><span class="label">الرصيد بعد كل حركة</span></div>
                <table class="schedule ledger">
                    <thead>
                        <tr><th>التاريخ</th><th>البيان</th><th class="e">عليه</th><th class="e">دفع</th><th class="e">الرصيد</th></tr>
                    </thead>
                    <tbody>
                        @foreach($ledger as $e)
                            <tr>
                                <td><span class="num">{{ $e['date']->format('Y-m-d') }}</span></td>
                                <td>{{ $e['label'] }}</td>
                                <td class="e debit">@if($e['debit'])<span class="num">{{ $money($e['debit']) }}</span>@else<span class="muted">-</span>@endif</td>
                                <td class="e credit">@if($e['credit'])<span class="num">{{ $money($e['credit']) }}</span>@else<span class="muted">-</span>@endif</td>
                                <td class="e bal"><span class="num">{{ $money($e['balance']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">الإجمالي</td>
                            <td class="e"><span class="num">{{ $money($ledger->sum('debit')) }}</span></td>
                            <td class="e" style="color: var(--good)"><span class="num">{{ $money($ledger->sum('credit')) }}</span></td>
                            <td class="e"><span class="num">{{ $money($ledger->last()['balance']) }}</span></td>
                        </tr>
                    </tfoot>
                </table>
            @endif

            {{-- Upcoming installments --}}
            @if($upcoming->isNotEmpty())
                <div class="section-title"><h2>الأقساط المستحقة</h2><span class="label">{{ $upcoming->count() }} قسط</span></div>
                <table class="schedule">
                    <thead>
                        <tr><th>تاريخ الاستحقاق</th><th>الفاتورة</th><th class="e">قيمة القسط</th><th class="e">الباقي منه</th><th>الحالة</th></tr>
                    </thead>
                    <tbody>
                        @foreach($upcoming as $inst)
                            @php $late = $inst->status === 'overdue' || $inst->due_date->lt($today->copy()->startOfDay()); @endphp
                            <tr>
                                <td><span class="num">{{ $inst->due_date->format('Y-m-d') }}</span></td>
                                <td><span class="num">{{ $inst->invoice_number }}</span></td>
                                <td class="e"><span class="num">{{ $money($inst->total_amount) }}</span></td>
                                <td class="e"><span class="num">{{ $money($inst->total_amount - $inst->paid_amount) }}</span></td>
                                <td>
                                    @if($late)
                                        <span class="tag tag-late"><i class="bi bi-exclamation-lg"></i> متأخر</span>
                                    @else
                                        <span class="tag tag-due"><i class="bi bi-clock"></i> مستحق</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <footer class="foot">
                <div>
                    <strong>شكراً لتعاملك مع {{ $shopName }}</strong>
                    لأي استفسار عن الحساب تواصل معانا{{ $shopPhone ? ' على ' : '' }}@if($shopPhone)<span class="num">{{ $shopPhone }}</span>@endif.
                </div>
                <div style="text-align: left">
                    تاريخ الإصدار <span class="num">{{ $today->format('Y-m-d') }}</span><br>
                    كشف حساب {{ $customer->name }}
                </div>
            </footer>
        </div>
    </main>

    @include('partials.document.share-script')
</body>
</html>
