@extends('layouts.app')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-person"></i> {{ $customer->name }}</h4>
@endsection

@section('content')
    <div class="row g-3">
        <!-- Customer Info -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">بيانات العميل</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th class="text-muted">الاسم</th>
                            <td>{{ $customer->name }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">الهاتف</th>
                            <td>{{ $customer->phone }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">البريد</th>
                            <td>{{ $customer->email ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">العنوان</th>
                            <td>{{ $customer->address ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">ملاحظات</th>
                            <td>{{ $customer->notes ?? '-' }}</td>
                        </tr>
                    </table>
                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> تعديل
                        </a>
                        <a href="{{ route('customers.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-right"></i> رجوع
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Installments -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">أقساط العميل</h6>
                    <a href="{{ route('installments.create') }}?customer_id={{ $customer->id }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> إضافة قسط
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>المبلغ الكلي</th>
                                    <th>قيمة القسط</th>
                                    <th>المدفوع</th>
                                    <th>المتبقي</th>
                                    <th>الحالة</th>
                                    <th>تاريخ الاستحقاق</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customer->installments as $installment)
                                    <tr>
                                        <td>{{ number_format($installment->total_amount, 2) }}</td>
                                        <td>{{ number_format($installment->installment_amount, 2) }}</td>
                                        <td class="text-success">{{ number_format($installment->paid_amount, 2) }}</td>
                                        <td class="text-danger">{{ number_format($installment->total_amount - $installment->paid_amount, 2) }}</td>
                                        <td>
                                            @if($installment->status === 'paid')
                                                <span class="badge bg-success">مدفوع</span>
                                            @elseif($installment->status === 'overdue')
                                                <span class="badge bg-danger">متأخر</span>
                                            @else
                                                <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                            @endif
                                        </td>
                                        <td>{{ $installment->due_date->format('Y-m-d') }}</td>
                                        <td>
                                            <a href="{{ route('installments.show', $installment) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">لا توجد أقساط لهذا العميل</td>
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
