@extends('layouts.app')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-receipt"></i> إدارة الأقساط</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <h6 class="mb-0">قائمة الأقساط</h6>
                <!-- Filters -->
                <form action="{{ route('installments.index') }}" method="GET" class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                        <option value="">كل الحالات</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>قيد الانتظار</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>مدفوع</option>
                        <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>متأخر</option>
                    </select>
                    <select name="customer_id" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                        <option value="">كل العملاء</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
            <a href="{{ route('installments.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة قسط
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>العميل</th>
                            <th>المبلغ الكلي</th>
                            <th>قيمة القسط</th>
                            <th>المدفوع</th>
                            <th>المتبقي</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($installments as $installment)
                            <tr>
                                <td>{{ $installment->id }}</td>
                                <td>
                                    <a href="{{ route('customers.show', $installment->customer) }}" class="text-decoration-none">
                                        {{ $installment->customer->name }}
                                    </a>
                                </td>
                                <td>{{ number_format($installment->total_amount, 2) }}</td>
                                <td>{{ number_format($installment->installment_amount, 2) }}</td>
                                <td class="text-success">{{ number_format($installment->paid_amount, 2) }}</td>
                                <td class="text-danger">{{ number_format($installment->total_amount - $installment->paid_amount, 2) }}</td>
                                <td>{{ $installment->due_date->format('Y-m-d') }}</td>
                                <td>
                                    @if($installment->status === 'paid')
                                        <span class="badge bg-success">مدفوع</span>
                                    @elseif($installment->status === 'overdue')
                                        <span class="badge bg-danger">متأخر</span>
                                    @else
                                        <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('installments.show', $installment) }}" class="btn btn-sm btn-outline-info" title="عرض">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('installments.edit', $installment) }}" class="btn btn-sm btn-outline-warning" title="تعديل">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('installments.destroy', $installment) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا القسط؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">لا توجد أقساط بعد</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($installments->hasPages())
            <div class="card-footer bg-white">
                {{ $installments->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
@endsection
