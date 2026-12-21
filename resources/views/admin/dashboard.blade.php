@extends('layouts.admin')

@section('page-title')
    <div class="page-heading">
        <h4 class="mb-0">لوحة تحكم الأدمن</h4>
        <div class="text-muted small mt-1">{{ now('Africa/Cairo')->locale('ar')->translatedFormat('l، j F Y') }} · نظرة عامة على النظام</div>
    </div>
@endsection

@section('page-actions')
    @if(Route::has('admin.workshops.create'))
        <a href="{{ route('admin.workshops.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> ورشة جديدة</a>
    @endif
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-shop"></i>
                    </div>
                    <div>
                        <div class="text-muted small">عدد الورش</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['workshops_count']) }}</div>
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
                        <div class="text-muted small">ورش نشطة</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['active_workshops']) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إجمالي الإيرادات</div>
                        <div class="fs-4 fw-bold">{{ money($stats['total_revenue']) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="text-muted small">اشتراكات معلقة</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['pending_subscriptions']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">إيرادات الاشتراكات</h6><div class="text-muted small fw-normal">اشتراكات مدفوعة، آخر 6 شهور، بالجنيه</div></div>
                <div class="card-body">
                    <div class="chart-box"><canvas id="revenueChart" role="img" aria-label="رسم بياني لإيرادات الاشتراكات"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">ورش جديدة</h6><div class="text-muted small fw-normal">عدد التسجيلات، آخر 6 شهور</div></div>
                <div class="card-body">
                    <div class="chart-box"><canvas id="signupsChart" role="img" aria-label="رسم بياني لتسجيلات الورش الجديدة"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <details class="chart-table">
                <summary><i class="bi bi-table"></i> عرض بيانات الرسومات كجدول</summary>
                <table class="table table-sm mt-2 bg-white">
                    <thead><tr><th>الشهر</th><th>الإيرادات</th><th>ورش جديدة</th></tr></thead>
                    <tbody>
                        @foreach($chart['labels'] as $i => $label)
                            <tr><td>{{ $label }}</td><td>{{ money($chart['revenue'][$i]) }}</td><td>{{ $chart['signups'][$i] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-shop text-primary"></i> آخر الورش المسجلة</h6>
                    <a href="{{ route('admin.workshops.index') }}" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    @if($recentWorkshops->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>اسم الورشة</th>
                                        <th>المالك</th>
                                        <th>الحالة</th>
                                        <th>الاشتراك</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentWorkshops as $workshop)
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.workshops.show', $workshop) }}" class="text-decoration-none fw-semibold">
                                                    {{ $workshop->shop_name }}
                                                </a>
                                            </td>
                                            <td>{{ $workshop->name }}</td>
                                            <td>
                                                @if($workshop->is_active)
                                                    <span class="badge bg-success">نشط</span>
                                                @else
                                                    <span class="badge bg-danger">معلق</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($workshop->hasActiveSubscription())
                                                    <span class="badge bg-success">فعّال</span>
                                                @else
                                                    <span class="badge bg-danger">منتهي</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2">لا توجد ورش مسجلة بعد</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-hourglass-split text-warning"></i> اشتراكات معلقة</h6>
                    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingSubscriptions->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>الورشة</th>
                                        <th>المبلغ</th>
                                        <th>التاريخ</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingSubscriptions as $subscription)
                                        <tr>
                                            <td>{{ $subscription->user->shop_name }}</td>
                                            <td>{{ money($subscription->amount) }}</td>
                                            <td>{{ $subscription->created_at->format('Y-m-d') }}</td>
                                            <td>
                                                <a href="{{ route('admin.subscriptions.show', $subscription) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-check-circle fs-1"></i>
                            <p class="mt-2">لا توجد اشتراكات معلقة</p>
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
        renderBarChart('revenueChart', { labels: @json($chart['labels']), money: true,
            emptyText: 'لا توجد اشتراكات مدفوعة في آخر 6 شهور',
            datasets: [{ label: 'الإيرادات', data: @json($chart['revenue']), color: '#257de0' }] });
        renderBarChart('signupsChart', { labels: @json($chart['labels']), money: false,
            datasets: [{ label: 'ورش جديدة', data: @json($chart['signups']), color: '#257de0' }] });
    </script>
@endsection
