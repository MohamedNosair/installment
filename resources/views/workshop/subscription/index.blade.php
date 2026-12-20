@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-credit-card"></i> اشتراكي</h4>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">حالة الاشتراك</h6>
                </div>
                <div class="card-body text-center">
                    @if($user->hasActiveSubscription())
                        <div class="mb-3">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                        </div>
                        <h5 class="text-success">اشتراك فعّال</h5>
                        <p class="text-muted">ينتهي في: {{ $user->subscription_ends_at->format('Y-m-d') }}</p>
                        <p class="text-muted">متبقي: {{ $user->subscription_ends_at->diffInDays(now()) }} يوم</p>
                    @else
                        <div class="mb-3">
                            <i class="bi bi-x-circle-fill text-danger" style="font-size: 3rem;"></i>
                        </div>
                        <h5 class="text-danger">اشتراك منتهي</h5>
                        <p class="text-muted">انتهى في: {{ $user->subscription_ends_at ? $user->subscription_ends_at->format('Y-m-d') : 'غير محدد' }}</p>
                    @endif
                    <a href="{{ route('workshop.subscription.renew') }}" class="btn btn-primary w-100 mt-2">
                        <i class="bi bi-arrow-repeat"></i> تجديد الاشتراك
                    </a>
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
                                    <th>#</th>
                                    <th>المبلغ</th>
                                    <th>من</th>
                                    <th>إلى</th>
                                    <th>طريقة الدفع</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($subscriptions as $subscription)
                                    <tr>
                                        <td>{{ $subscription->id }}</td>
                                        <td>{{ number_format($subscription->amount, 2) }}</td>
                                        <td>{{ $subscription->start_date->format('Y-m-d') }}</td>
                                        <td>{{ $subscription->end_date->format('Y-m-d') }}</td>
                                        <td>
                                            @if($subscription->payment_method === 'manual')
                                                <span class="badge bg-info">يدوي</span>
                                            @else
                                                <span class="badge bg-primary">إلكتروني</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($subscription->status === 'paid')
                                                <span class="badge bg-success">مدفوع</span>
                                            @elseif($subscription->status === 'pending')
                                                <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                            @else
                                                <span class="badge bg-danger">فشل</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">لا توجد اشتراكات بعد</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($subscriptions->hasPages())
                    <div class="card-footer bg-white">{{ $subscriptions->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
