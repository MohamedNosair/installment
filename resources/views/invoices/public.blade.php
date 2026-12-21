@php
    $shopName = $invoice->branch->name ?? $invoice->user->shop_name ?? 'ورشة';
    $shopPhone = $invoice->branch->phone ?? $invoice->user->phone ?? null;
    $shopAddress = $invoice->branch->address ?? $invoice->user->address ?? null;

    $paidInstallments = $invoice->installments->sum('paid_amount');
    $paidTotal = $invoice->down_payment + $paidInstallments;
    $remaining = max($invoice->total_amount - $paidInstallments, 0);
    $paidPct = $invoice->subtotal > 0 ? min(round($paidTotal / $invoice->subtotal * 100), 100) : 0;

    $statusLabel = match ($invoice->status) {
        'paid' => 'مدفوعة بالكامل',
        'cancelled' => 'ملغية',
        default => 'قيد السداد',
    };
    // Inside the LTR .num spans, flip back to RTL so "ج.م" sits after the number the Arabic way.
    $money = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="rtl" style="unicode-bidi: isolate">' . e(money($v)) . '</span>');

    // The shop owner opening their own invoice gets "send to customer" tools.
    $isOwner = auth()->check() && auth()->id() === $invoice->user_id;
    $waNumber = whatsapp_number($invoice->customer->phone);
    $waText = "أهلاً {$invoice->customer->name}،\n"
        . "مرفق فاتورتك رقم {$invoice->invoice_number} من {$shopName}.\n"
        . "قيمة الفاتورة: " . money($invoice->subtotal) . "\n"
        . "المتبقي: " . money($remaining) . "\n\n"
        . "تقدر تشوف الفاتورة أونلاين من هنا:\n" . url()->current();
    $imageName = 'فاتورة-' . $invoice->invoice_number . '.png';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>فاتورة {{ $invoice->invoice_number }} · {{ $shopName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link crossorigin="anonymous" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link crossorigin="anonymous" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.document.styles')
</head>
<body>
    @include('partials.document.toolbar', [
        'hint' => 'فاتورة إلكترونية صادرة من ' . $shopName,
        'customerName' => $invoice->customer->name,
        'docLabel' => 'صورة الفاتورة',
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
                    <div class="title">فاتورة</div>
                    <div class="no"><span class="num">{{ $invoice->invoice_number }}</span></div>
                    <span class="pill {{ $invoice->status === 'paid' ? 'pill-paid' : ($invoice->status === 'cancelled' ? 'pill-cancelled' : 'pill-open') }}">
                        <i class="bi {{ $invoice->status === 'paid' ? 'bi-check-circle-fill' : ($invoice->status === 'cancelled' ? 'bi-x-circle-fill' : 'bi-hourglass-split') }}"></i>
                        {{ $statusLabel }}
                    </span>
                </div>
            </header>

            <section class="parties">
                <div class="party">
                    <div class="label">فاتورة إلى</div>
                    <div class="value">{{ $invoice->customer->name }}</div>
                    @if($invoice->customer->phone)<div class="sub"><i class="bi bi-telephone"></i> <span class="num">{{ $invoice->customer->phone }}</span></div>@endif
                    @if($invoice->customer->address)<div class="sub"><i class="bi bi-geo-alt"></i> {{ $invoice->customer->address }}</div>@endif
                    @if($invoice->customer->email)<div class="sub"><i class="bi bi-envelope"></i> <span class="num">{{ $invoice->customer->email }}</span></div>@endif
                </div>
                <div class="party">
                    <div class="label">تاريخ الفاتورة</div>
                    <div class="value">{{ $invoice->invoice_date->locale('ar')->translatedFormat('j F Y') }}</div>
                    <div class="sub"><span class="num">{{ $invoice->invoice_date->format('Y-m-d') }}</span></div>
                </div>
                <div class="party">
                    <div class="label">طريقة الدفع</div>
                    <div class="value">{{ $invoice->payment_method === 'cash' ? 'كاش' : 'أقساط' }}</div>
                    @if($invoice->payment_method !== 'cash')<div class="sub">على {{ $invoice->num_months }} شهر</div>@endif
                </div>
            </section>

            <table class="items">
                <thead>
                    <tr>
                        <th class="idx">#</th>
                        <th>الصنف</th>
                        <th class="c hide-sm">سعر الوحدة</th>
                        <th class="c">الكمية</th>
                        <th class="e">الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->items as $i => $item)
                        <tr>
                            <td class="idx"><span class="num">{{ $i + 1 }}</span></td>
                            <td class="name">{{ $item->product_name }}</td>
                            <td class="c hide-sm"><span class="num">{{ $money($item->unit_price) }}</span></td>
                            <td class="c"><span class="num">{{ $item->quantity }}</span></td>
                            <td class="e"><span class="num">{{ $money($item->line_total) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <section class="bottom">
                <div>
                    @if($invoice->status !== 'cancelled' && $invoice->subtotal > 0)
                        @php
                            // Inline SVG donut: prints exactly as shown, no JavaScript needed.
                            $r = 42; $c = 2 * M_PI * $r;
                            $remainingAll = max($invoice->subtotal - $paidTotal, 0);
                            $gap = ($paidTotal > 0 && $remainingAll > 0) ? 3 : 0;
                            $paidLen = max($c * $paidTotal / $invoice->subtotal - $gap, 0);
                            $remLen = max($c * $remainingAll / $invoice->subtotal - $gap, 0);
                        @endphp
                        <div class="mini-chart">
                            <svg viewBox="0 0 100 100" class="donut" role="img" aria-label="اتدفع {{ $paidPct }}% من قيمة الفاتورة">
                                <circle cx="50" cy="50" r="{{ $r }}" fill="none" stroke="#eef0f4" stroke-width="12"/>
                                @if($paidLen > 0)
                                    <circle cx="50" cy="50" r="{{ $r }}" fill="none" stroke="#2f54eb" stroke-width="12" stroke-linecap="butt"
                                            stroke-dasharray="{{ round($paidLen, 2) }} {{ round($c, 2) }}" transform="rotate(-90 50 50)"/>
                                @endif
                                @if($remLen > 0)
                                    <circle cx="50" cy="50" r="{{ $r }}" fill="none" stroke="#f47230" stroke-width="12" stroke-linecap="butt"
                                            stroke-dasharray="{{ round($remLen, 2) }} {{ round($c, 2) }}"
                                            stroke-dashoffset="{{ round(-($paidLen + $gap), 2) }}" transform="rotate(-90 50 50)"/>
                                @endif
                                <text x="50" y="49" text-anchor="middle" class="donut-pct">{{ $paidPct }}%</text>
                                <text x="50" y="63" text-anchor="middle" class="donut-cap">مدفوع</text>
                            </svg>
                            <div class="mini-legend">
                                <div class="label">ملخص السداد</div>
                                <div class="lg-row"><span><i class="sw" style="background:#2f54eb"></i> المدفوع</span><span class="num">{{ $money($paidTotal) }}</span></div>
                                <div class="lg-row"><span><i class="sw" style="background:#f47230"></i> المتبقي</span><span class="num">{{ $money($remainingAll) }}</span></div>
                                <div class="lg-row lg-total"><span>قيمة الفاتورة</span><span class="num">{{ $money($invoice->subtotal) }}</span></div>
                            </div>
                        </div>
                    @endif
                    @if($invoice->notes)
                        <div class="note"><i class="bi bi-chat-left-text"></i> {{ $invoice->notes }}</div>
                    @endif
                </div>

                <div class="totals">
                    <div class="row"><span>المجموع</span><span class="num">{{ $money($invoice->subtotal) }}</span></div>
                    @if($invoice->down_payment > 0)
                        <div class="row"><span>المقدم</span><span class="num">{{ $money($invoice->down_payment) }}</span></div>
                    @endif
                    @if($paidInstallments > 0)
                        <div class="row"><span>أقساط مدفوعة</span><span class="num">{{ $money($paidInstallments) }}</span></div>
                    @endif
                    <div class="row grand"><span>المتبقي</span><span><span class="num">{{ $money($remaining) }}</span></span></div>
                </div>
            </section>

            @if($invoice->installments->count() > 0)
                <div class="section-title">
                    <h2>جدول الأقساط</h2>
                    <span class="label">{{ $invoice->installments->where('status', 'paid')->count() }} من {{ $invoice->installments->count() }} مدفوع</span>
                </div>
                <div class="inst-strip" role="img" aria-label="حالة الأقساط بالترتيب">
                    @foreach($invoice->installments->sortBy('due_date')->values() as $i => $inst)
                        @php
                            $stIsPaid = $inst->status === 'paid';
                            $stIsLate = ! $stIsPaid && ($inst->status === 'overdue' || $inst->due_date->isPast());
                            $partial = ! $stIsPaid && $inst->total_amount > 0 ? min($inst->paid_amount / $inst->total_amount * 100, 100) : 0;
                        @endphp
                        <div class="seg {{ $stIsPaid ? 'seg-paid' : ($stIsLate ? 'seg-late' : 'seg-due') }}" title="قسط {{ $i + 1 }} · {{ $inst->due_date->format('Y-m-d') }}">
                            @if($partial > 0)<span class="seg-fill" style="width: {{ round($partial) }}%"></span>@endif
                        </div>
                    @endforeach
                </div>
                <div class="strip-legend">
                    <span><i class="sw" style="background:#2f54eb"></i> مدفوع</span>
                    <span><i class="sw" style="background:#d0d5dd"></i> لسه مستحق</span>
                    <span><i class="sw" style="background:#f04438"></i> متأخر</span>
                </div>
                <table class="schedule">
                    <thead>
                        <tr><th>#</th><th>تاريخ الاستحقاق</th><th class="e">قيمة القسط</th><th class="e">المدفوع</th><th>الحالة</th></tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->installments->sortBy('due_date')->values() as $i => $inst)
                            @php
                                $isPaid = $inst->status === 'paid';
                                $isLate = ! $isPaid && ($inst->status === 'overdue' || $inst->due_date->isPast());
                            @endphp
                            <tr>
                                <td><span class="num">{{ $i + 1 }}</span></td>
                                <td><span class="num">{{ $inst->due_date->format('Y-m-d') }}</span></td>
                                <td class="e"><span class="num">{{ $money($inst->total_amount) }}</span></td>
                                <td class="e"><span class="num">{{ $money($inst->paid_amount) }}</span></td>
                                <td>
                                    @if($isPaid)
                                        <span class="tag tag-paid"><i class="bi bi-check-lg"></i> مدفوع</span>
                                    @elseif($isLate)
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
                    لأي استفسار عن الفاتورة تواصل معانا{{ $shopPhone ? ' على ' : '' }}@if($shopPhone)<span class="num">{{ $shopPhone }}</span>@endif.
                </div>
                <div style="text-align: left">
                    تاريخ الإصدار <span class="num">{{ $invoice->created_at?->format('Y-m-d') ?? $invoice->invoice_date->format('Y-m-d') }}</span><br>
                    فاتورة رقم <span class="num">{{ $invoice->invoice_number }}</span>
                </div>
            </footer>
        </div>
    </main>

    @include('partials.document.share-script')
</body>
</html>
