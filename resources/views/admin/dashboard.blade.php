@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-speedometer2"></i> لوحة تحكم الأدمن</h4>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3">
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
        <div class="col-md-3">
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
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إجمالي الإيرادات</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['total_revenue'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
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
                                            <td>{{ number_format($subscription->amount, 2) }}</td>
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
