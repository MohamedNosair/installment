@extends('layouts.app')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-speedometer2"></i> لوحة التحكم</h4>
@endsection

@section('content')
    <!-- Stats Cards -->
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
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div>
                        <div class="text-muted small">إجمالي الأقساط</div>
                        <div class="fs-4 fw-bold">{{ number_format($stats['total_amount'], 2) }}</div>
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
        <!-- Overdue Installments -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="bi bi-exclamation-circle text-danger"></i> أقساط متأخرة</h6>
                </div>
                <div class="card-body p-0">
                    @if($overdueInstallments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>العميل</th>
                                        <th>المبلغ المتبقي</th>
                                        <th>تاريخ الاستحقاق</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($overdueInstallments as $installment)
                                        <tr>
                                            <td>{{ $installment->customer->name }}</td>
                                            <td>{{ number_format($installment->total_amount - $installment->paid_amount, 2) }}</td>
                                            <td><span class="text-danger">{{ $installment->due_date->format('Y-m-d') }}</span></td>
                                            <td>
                                                <a href="{{ route('installments.show', $installment) }}" class="btn btn-sm btn-outline-primary">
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
                            <p class="mt-2">لا توجد أقساط متأخرة</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Installments -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="bi bi-clock-history text-primary"></i> آخر الأقساط</h6>
                </div>
                <div class="card-body p-0">
                    @if($recentInstallments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>العميل</th>
                                        <th>المبلغ الكلي</th>
                                        <th>الحالة</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentInstallments as $installment)
                                        <tr>
                                            <td>{{ $installment->customer->name }}</td>
                                            <td>{{ number_format($installment->total_amount, 2) }}</td>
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
                                                <a href="{{ route('installments.show', $installment) }}" class="btn btn-sm btn-outline-primary">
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
                            <p class="mt-2">لا توجد أقساط بعد</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
