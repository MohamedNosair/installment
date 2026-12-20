@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-shop"></i> {{ $workshop->shop_name }}</h4>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">بيانات الورشة</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr><th class="text-muted">اسم الورشة</th><td>{{ $workshop->shop_name }}</td></tr>
                        <tr><th class="text-muted">المالك</th><td>{{ $workshop->name }}</td></tr>
                        <tr><th class="text-muted">البريد</th><td>{{ $workshop->email }}</td></tr>
                        <tr><th class="text-muted">الهاتف</th><td>{{ $workshop->phone }}</td></tr>
                        <tr><th class="text-muted">العنوان</th><td>{{ $workshop->address ?? '-' }}</td></tr>
                        <tr>
                            <th class="text-muted">الحالة</th>
                            <td>
                                @if($workshop->is_active)
                                    <span class="badge bg-success">نشط</span>
                                @else
                                    <span class="badge bg-danger">معلق</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">الاشتراك</th>
                            <td>
                                @if($workshop->hasActiveSubscription())
                                    <span class="badge bg-success">فعّال حتى {{ $workshop->subscription_ends_at->format('Y-m-d') }}</span>
                                @else
                                    <span class="badge bg-danger">منتهي</span>
                                @endif
                            </td>
                        </tr>
                        <tr><th class="text-muted">تاريخ التسجيل</th><td>{{ $workshop->created_at->format('Y-m-d') }}</td></tr>
                    </table>

                    <div class="row g-2 mt-3">
                        <div class="col-4 text-center">
                            <div class="fw-bold fs-5">{{ $stats['customers_count'] }}</div>
                            <small class="text-muted">عملاء</small>
                        </div>
                        <div class="col-4 text-center">
                            <div class="fw-bold fs-5">{{ $stats['products_count'] }}</div>
                            <small class="text-muted">منتجات</small>
                        </div>
                        <div class="col-4 text-center">
                            <div class="fw-bold fs-5">{{ $stats['installments_count'] }}</div>
                            <small class="text-muted">أقساط</small>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('admin.workshops.edit', $workshop) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> تعديل</a>
                        <a href="{{ route('admin.workshops.index') }}" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-right"></i> رجوع</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">سجل الاشتراكات</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>المبلغ</th>
                                    <th>من</th>
                                    <th>إلى</th>
                                    <th>الطريقة</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($workshop->subscriptions as $subscription)
                                    <tr>
                                        <td>{{ number_format($subscription->amount, 2) }}</td>
                                        <td>{{ $subscription->start_date->format('Y-m-d') }}</td>
                                        <td>{{ $subscription->end_date->format('Y-m-d') }}</td>
                                        <td>{{ $subscription->payment_method === 'manual' ? 'يدوي' : 'إلكتروني' }}</td>
                                        <td>
                                            @if($subscription->status === 'paid')
                                                <span class="badge bg-success">مدفوع</span>
                                            @elseif($subscription->status === 'pending')
                                                <span class="badge bg-warning text-dark">معلق</span>
                                            @else
                                                <span class="badge bg-danger">فشل</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">لا توجد اشتراكات</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
