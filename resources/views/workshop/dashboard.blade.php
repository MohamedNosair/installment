@extends('layouts.workshop')

@section('page-title')
    <div class="page-heading">
        @php $cairoNow = now('Africa/Cairo'); @endphp
        @include('partials.greeting', ['name' => Str::before(Auth::user()->name, ' ')])
        <div class="text-muted small mt-1">{{ $cairoNow->locale('ar')->translatedFormat('l، j F Y') }} · ملخص أداء الفرع</div>
    </div>
@endsection

@section('page-actions')
    @if(Route::has('workshop.customers.create'))
        <a href="{{ route('workshop.customers.create') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-plus"></i> عميل جديد</a>
    @endif
    @if(Route::has('workshop.invoices.create'))
        <a href="{{ route('workshop.invoices.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> فاتورة جديدة</a>
    @endif
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="text-muted small">عدد العملاء</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['customers_count']) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div>
                        <div class="text-muted small">عدد الفواتير</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['invoices_count']) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <div class="text-muted small">المحصّل</div>
                        <div class="fs-4 fw-bold">{{ money($stats['paid_amount']) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div>
                        <div class="text-muted small">المتبقي</div>
                        <div class="fs-4 fw-bold">{{ money($stats['remaining_amount']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $statusMeta = [
            'paid' => ['مدفوعة', '#12b76a', 'bi-check-circle-fill'],
            'active' => ['نشطة', '#f79009', 'bi-hourglass-split'],
            'cancelled' => ['ملغية', '#98a2b3', 'bi-x-circle-fill'],
        ];
        $statusTotal = $statusCounts->sum();
        $statusSlices = $statusCounts->map(fn ($count, $status) => [
            'label' => $statusMeta[$status][0] ?? $status,
            'value' => (int) $count,
            'color' => $statusMeta[$status][1] ?? '#98a2b3',
        ])->values();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">التحصيل</h6><div class="text-muted small fw-normal">المحصّل والمتبقي من إجمالي الأقساط</div></div>
                <div class="card-body">
                    <div class="donut-summary">
                        <div class="donut-wrap">
                            <canvas id="collectionDonut" role="img" aria-label="المحصّل {{ money($stats['paid_amount']) }} والمتبقي {{ money($stats['remaining_amount']) }}"></canvas>
                            <div class="donut-center">
                                <div class="donut-value">{{ $stats['collection_rate'] }}<span>%</span></div>
                                <div class="donut-label">نسبة التحصيل</div>
                            </div>
                        </div>
                        <div class="donut-legend">
                            <div class="legend-row"><span class="legend-key"><span class="dot" style="background:#257de0"></span> المحصّل</span><span class="legend-val">{{ money($stats['paid_amount']) }}</span></div>
                            <div class="legend-row"><span class="legend-key"><span class="dot" style="background:#f47230"></span> المتبقي</span><span class="legend-val">{{ money($stats['remaining_amount']) }}</span></div>
                            <div class="legend-row legend-total"><span class="legend-key">إجمالي الأقساط</span><span class="legend-val">{{ money($stats['total_amount']) }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">الفواتير حسب الحالة</h6><div class="text-muted small fw-normal">عدد الفواتير في الفرع</div></div>
                <div class="card-body">
                    <div class="donut-summary">
                        <div class="donut-wrap">
                            <canvas id="statusDonut" role="img" aria-label="توزيع الفواتير حسب الحالة"></canvas>
                            <div class="donut-center">
                                <div class="donut-value">{{ $statusTotal }}</div>
                                <div class="donut-label">فاتورة</div>
                            </div>
                        </div>
                        <div class="donut-legend">
                            @forelse($statusCounts as $status => $count)
                                @php [$label, $color, $icon] = $statusMeta[$status] ?? [$status, '#98a2b3', 'bi-circle']; @endphp
                                <div class="legend-row">
                                    <span class="legend-key"><i class="bi {{ $icon }}" style="color: {{ $color }}"></i> {{ $label }}</span>
                                    <span class="legend-val">{{ $count }} <small class="text-muted fw-normal">({{ round($count / max($statusTotal, 1) * 100) }}%)</small></span>
                                </div>
                            @empty
                                <div class="text-muted small">لا توجد فواتير بعد</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="bi bi-exclamation-circle text-warning"></i> فواتير نشطة</h6>
                </div>
                <div class="card-body p-0">
                    @if($activeInvoices->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>رقم الفاتورة</th>
                                        <th>العميل</th>
                                        <th>المتبقي</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($activeInvoices as $invoice)
                                        <tr>
                                            <td class="fw-bold">{{ $invoice->invoice_number }}</td>
                                            <td>{{ $invoice->customer->name }}</td>
                                            <td class="text-danger fw-bold">{{ money($invoice->remaining) }}</td>
                                            <td>
                                                <a href="{{ route('workshop.customers.show', $invoice->customer) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-check-circle fs-1"></i>
                            <p class="mt-2">لا توجد فواتير نشطة</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="bi bi-clock-history text-primary"></i> آخر الفواتير</h6>
                </div>
                <div class="card-body p-0">
                    @if($recentInvoices->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>رقم الفاتورة</th>
                                        <th>العميل</th>
                                        <th>الإجمالي</th>
                                        <th>الحالة</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentInvoices as $invoice)
                                        <tr>
                                            <td class="fw-bold">{{ $invoice->invoice_number }}</td>
                                            <td>{{ $invoice->customer->name }}</td>
                                            <td>{{ money($invoice->subtotal) }}</td>
                                            <td>
                                                @if($invoice->status === 'paid')
                                                    <span class="badge bg-success">مدفوعة</span>
                                                @elseif($invoice->status === 'cancelled')
                                                    <span class="badge bg-secondary">ملغية</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">نشطة</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('workshop.customers.show', $invoice->customer) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2">لا توجد فواتير بعد</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/charts.js') }}?v=6"></script>
    <script>
        renderDonutChart('collectionDonut', {
            money: true,
            slices: [
                { label: 'المحصّل', value: {{ round((float) $stats['paid_amount'], 2) }}, color: '#257de0' },
                { label: 'المتبقي', value: {{ round((float) $stats['remaining_amount'], 2) }}, color: '#f47230' },
            ],
        });
        renderDonutChart('statusDonut', { money: false, slices: @json($statusSlices) });
    </script>
@endsection
