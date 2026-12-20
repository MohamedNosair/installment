@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-credit-card"></i> تفاصيل الاشتراك #{{ $subscription->id }}</h4>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <th class="text-muted" style="width: 30%;">الورشة</th>
                            <td>
                                <a href="{{ route('admin.workshops.show', $subscription->user) }}">{{ $subscription->user->shop_name }}</a>
                                ({{ $subscription->user->name }})
                            </td>
                        </tr>
                        <tr><th class="text-muted">المبلغ</th><td>{{ number_format($subscription->amount, 2) }}</td></tr>
                        <tr><th class="text-muted">تاريخ البداية</th><td>{{ $subscription->start_date->format('Y-m-d') }}</td></tr>
                        <tr><th class="text-muted">تاريخ النهاية</th><td>{{ $subscription->end_date->format('Y-m-d') }}</td></tr>
                        <tr><th class="text-muted">طريقة الدفع</th><td>{{ $subscription->payment_method === 'manual' ? 'يدوي' : 'إلكتروني' }}</td></tr>
                        <tr>
                            <th class="text-muted">الحالة</th>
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
                        @if($subscription->transaction_id)
                            <tr><th class="text-muted">رقم العملية</th><td>{{ $subscription->transaction_id }}</td></tr>
                        @endif
                        @if($subscription->notes)
                            <tr><th class="text-muted">ملاحظات</th><td>{{ $subscription->notes }}</td></tr>
                        @endif
                        <tr><th class="text-muted">سجّلها</th><td>{{ $subscription->recorder->name ?? 'النظام' }}</td></tr>
                        <tr><th class="text-muted">تاريخ التسجيل</th><td>{{ $subscription->created_at->format('Y-m-d H:i') }}</td></tr>
                    </table>

                    <div class="d-flex gap-2">
                        @if($subscription->status === 'pending')
                            <form action="{{ route('admin.subscriptions.approve', $subscription) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('تأكيد هذا الاشتراك؟')">
                                    <i class="bi bi-check-circle"></i> تأكيد الاشتراك
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-right"></i> رجوع</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
