@extends('layouts.app')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-receipt"></i> تفاصيل القسط #{{ $installment->id }}</h4>
@endsection

@section('content')
    <div class="row g-3">
        <!-- Installment Info -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">بيانات القسط</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th class="text-muted">العميل</th>
                            <td>
                                <a href="{{ route('customers.show', $installment->customer) }}">
                                    {{ $installment->customer->name }}
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">المبلغ الكلي</th>
                            <td>{{ number_format($installment->total_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">قيمة القسط</th>
                            <td>{{ number_format($installment->installment_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">المدفوع</th>
                            <td class="text-success fw-bold">{{ number_format($installment->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">المتبقي</th>
                            <td class="text-danger fw-bold">{{ number_format($installment->total_amount - $installment->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">تاريخ الاستحقاق</th>
                            <td>{{ $installment->due_date->format('Y-m-d') }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">الحالة</th>
                            <td>
                                @if($installment->status === 'paid')
                                    <span class="badge bg-success">مدفوع</span>
                                @elseif($installment->status === 'overdue')
                                    <span class="badge bg-danger">متأخر</span>
                                @else
                                    <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                @endif
                            </td>
                        </tr>
                        @if($installment->notes)
                            <tr>
                                <th class="text-muted">ملاحظات</th>
                                <td>{{ $installment->notes }}</td>
                            </tr>
                        @endif
                    </table>

                    <!-- Progress Bar -->
                    @php
                        $percentage = $installment->total_amount > 0
                            ? round(($installment->paid_amount / $installment->total_amount) * 100)
                            : 0;
                    @endphp
                    <div class="mt-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>نسبة السداد</span>
                            <span>{{ $percentage }}%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-success" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('installments.edit', $installment) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> تعديل
                        </a>
                        <a href="{{ route('installments.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-right"></i> رجوع
                        </a>
                    </div>
                </div>
            </div>

            <!-- Payment Form -->
            @if($installment->status !== 'paid')
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-cash text-success"></i> تسجيل دفعة جديدة</h6>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('payments.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="installment_id" value="{{ $installment->id }}">

                            <div class="mb-3">
                                <label for="amount" class="form-label">المبلغ <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" max="{{ $installment->total_amount - $installment->paid_amount }}" class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount" value="{{ old('amount') }}" required>
                                <div class="form-text">المتبقي: {{ number_format($installment->total_amount - $installment->paid_amount, 2) }}</div>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="payment_date" class="form-label">تاريخ الدفع <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('payment_date') is-invalid @enderror" id="payment_date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                                @error('payment_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="payment_notes" class="form-label">ملاحظات</label>
                                <textarea class="form-control" id="payment_notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle"></i> تسجيل الدفعة
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <!-- Payment History -->
        <div class="col-md-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-clock-history"></i> سجل المدفوعات</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>المبلغ</th>
                                    <th>تاريخ الدفع</th>
                                    <th>ملاحظات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($installment->payments as $payment)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="text-success fw-bold">{{ number_format($payment->amount, 2) }}</td>
                                        <td>{{ $payment->payment_date->format('Y-m-d') }}</td>
                                        <td>{{ $payment->notes ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">لا توجد مدفوعات بعد</td>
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
