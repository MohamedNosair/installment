@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-credit-card"></i> إدارة الاشتراكات</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">قائمة الاشتراكات</h6>
            <a href="{{ route('admin.subscriptions.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> تسجيل اشتراك يدوي
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>الورشة</th>
                            <th>المبلغ</th>
                            <th>من</th>
                            <th>إلى</th>
                            <th>الطريقة</th>
                            <th>الحالة</th>
                            <th>سجّلها</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $subscription)
                            <tr>
                                <td>{{ $subscription->id }}</td>
                                <td>
                                    <a href="{{ route('admin.workshops.show', $subscription->user) }}" class="text-decoration-none">
                                        {{ $subscription->user->shop_name }}
                                    </a>
                                </td>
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
                                <td>{{ $subscription->recorder->name ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('admin.subscriptions.show', $subscription) }}" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                                    @if($subscription->status === 'pending')
                                        <form action="{{ route('admin.subscriptions.approve', $subscription) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="تأكيد" onclick="return confirm('تأكيد هذا الاشتراك؟')">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">لا توجد اشتراكات بعد</td>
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
@endsection
