@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-speedometer2"></i> لوحة التحكم</h4>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3">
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
        <div class="col-md-3">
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
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <div class="text-muted small">المحصّل</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['paid_amount'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div>
                        <div class="text-muted small">المتبقي</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['remaining_amount'], 2) }}</div>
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
                                            <td class="text-danger fw-bold">{{ number_format($invoice->remaining, 2) }}</td>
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
                                            <td>{{ number_format($invoice->subtotal, 2) }}</td>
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
