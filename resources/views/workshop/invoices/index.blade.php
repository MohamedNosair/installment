@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-file-earmark-text"></i> الفواتير</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div class="d-flex gap-2 align-items-center">
                <form method="GET" class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm" style="width: 150px" onchange="this.form.submit()">
                        <option value="">كل الحالات</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>نشطة</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>مدفوعة</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>ملغية</option>
                    </select>
                    <select name="customer_id" class="form-select form-select-sm" style="width: 200px" onchange="this.form.submit()">
                        <option value="">كل العملاء</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
            <a href="{{ route('workshop.invoices.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> فاتورة جديدة
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>رقم الفاتورة</th>
                            <th>العميل</th>
                            <th>التاريخ</th>
                            <th>الإجمالي</th>
                            <th>المقدم</th>
                            <th>المتبقي</th>
                            <th>الحالة</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $invoice)
                            <tr>
                                <td class="fw-bold">{{ $invoice->invoice_number }}</td>
                                <td>
                                    <a href="{{ route('workshop.customers.show', $invoice->customer) }}" class="text-decoration-none">
                                        {{ $invoice->customer->name }}
                                    </a>
                                </td>
                                <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                <td>{{ number_format($invoice->subtotal, 2) }}</td>
                                <td>{{ number_format($invoice->down_payment, 2) }}</td>
                                <td class="text-danger fw-bold">{{ number_format($invoice->remaining, 2) }}</td>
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
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('workshop.customers.show', $invoice->customer) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if($invoice->status !== 'paid')
                                            <form action="{{ route('workshop.invoices.destroy', $invoice) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه الفاتورة؟')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-file-earmark-x fs-1"></i>
                                    <p class="mt-2">لا توجد فواتير بعد</p>
                                    <a href="{{ route('workshop.invoices.create') }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-plus-circle"></i> إنشاء فاتورة
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">
        {{ $invoices->withQueryString()->links() }}
    </div>
@endsection
