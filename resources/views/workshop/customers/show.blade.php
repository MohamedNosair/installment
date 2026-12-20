@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-person"></i> {{ $customer->name }}</h4>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">بيانات العميل</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr><th class="text-muted">الاسم</th><td>{{ $customer->name }}</td></tr>
                        <tr><th class="text-muted">الهاتف</th><td>{{ $customer->phone }}</td></tr>
                        <tr><th class="text-muted">البريد</th><td>{{ $customer->email ?? '-' }}</td></tr>
                        <tr><th class="text-muted">العنوان</th><td>{{ $customer->address ?? '-' }}</td></tr>
                        <tr><th class="text-muted">ملاحظات</th><td>{{ $customer->notes ?? '-' }}</td></tr>
                    </table>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="{{ route('workshop.customers.edit', $customer) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> تعديل</a>
                        <a href="{{ route('workshop.customers.index') }}" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-right"></i> رجوع</a>
                        @if($customer->share_token)
                            @php
                                $statementUrl = route('customer.statement', $customer->share_token);
                                $phone = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
                                if (str_starts_with($phone, '0')) {
                                    $phone = '2' . $phone;
                                }
                                $totalInv = $customer->invoices->sum('subtotal');
                                $totalPaidCalc = $customer->invoices->sum(fn($inv) => $inv->paid_amount);
                                $totalRem = $totalInv - $totalPaidCalc;
                                $waMsg = "كشف حساب: {$customer->name}\n"
                                    . "إجمالي: " . number_format($totalInv, 2) . "\n"
                                    . "المدفوع: " . number_format($totalPaidCalc, 2) . "\n"
                                    . "المتبقي: " . number_format($totalRem, 2) . "\n\n"
                                    . "لمشاهدة التفاصيل:\n{$statementUrl}";
                                $waUrl = "https://wa.me/{$phone}?text=" . urlencode($waMsg);
                            @endphp
                            <a href="{{ $waUrl }}" target="_blank" class="btn btn-success btn-sm">
                                <i class="bi bi-whatsapp"></i> كشف حساب
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- فورم تسجيل دفعة --}}
            @php
                $openInstallments = $customer->installments->where('status', '!=', 'paid');
                $totalRemainingAll = $openInstallments->sum(fn($i) => $i->total_amount - $i->paid_amount);
            @endphp
            @if($totalRemainingAll > 0)
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-cash text-success"></i> تسجيل دفعة</h6>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-light border mb-3 py-2 text-center">
                            المتبقي: <strong class="text-danger">{{ number_format($totalRemainingAll, 2) }}</strong>
                        </div>

                        <form action="{{ route('workshop.payments.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="redirect_to_customer" value="{{ $customer->id }}">

                            <div class="mb-3">
                                <label for="amount" class="form-label">المبلغ <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" max="{{ $totalRemainingAll }}" class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount" value="{{ old('amount') }}" required>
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
                                <label for="notes" class="form-label">ملاحظات</label>
                                <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle"></i> تسجيل الدفعة
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-md-8">
            @php
                $payments = $customer->installments
                    ->flatMap(fn($inst) => $inst->payments)
                    ->sortByDesc('payment_date');
            @endphp
            {{-- فواتير العميل --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-file-earmark-text"></i> فواتير العميل</h6>
                    <div class="d-flex gap-2">
                        @if($payments->count() > 0)
                            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#paymentsModal">
                                <i class="bi bi-cash-stack"></i> سجل الدفعات ({{ $payments->count() }})
                            </button>
                        @endif
                        <a href="{{ route('workshop.invoices.create') }}?customer_id={{ $customer->id }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> إنشاء فاتورة
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم الفاتورة</th>
                                    <th>التاريخ</th>
                                    <th>الإجمالي</th>
                                    <th>المدفوع</th>
                                    <th>المتبقي</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customer->invoices as $invoice)
                                    <tr role="button" data-bs-toggle="modal" data-bs-target="#invoiceModal-{{ $invoice->id }}">
                                        <td class="fw-bold">{{ $invoice->invoice_number }}</td>
                                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                        <td>{{ number_format($invoice->subtotal, 2) }}</td>
                                        <td class="text-success">{{ number_format($invoice->down_payment + $invoice->paid_amount, 2) }}</td>
                                        <td class="text-danger fw-bold">{{ number_format($invoice->remaining, 2) }}</td>
                                        <td>
                                            @if($invoice->status === 'paid')
                                                <span class="badge bg-success">مدفوعة</span>
                                            @else
                                                <span class="badge bg-warning text-dark">نشطة</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">لا توجد فواتير لهذا العميل</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($customer->invoices->count() > 0)
                                <tfoot class="table-light">
                                    <tr class="fw-bold">
                                        <td colspan="2">الإجمالي</td>
                                        <td>{{ number_format($customer->invoices->sum('subtotal'), 2) }}</td>
                                        <td class="text-success">{{ number_format($customer->invoices->sum(fn($inv) => $inv->down_payment + $inv->paid_amount), 2) }}</td>
                                        <td class="text-danger">{{ number_format($customer->invoices->sum(fn($inv) => $inv->remaining), 2) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Modal سجل الدفعات --}}
    @if($payments->count() > 0)
        <div class="modal fade" id="paymentsModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-cash-stack text-success"></i> سجل الدفعات - {{ $customer->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>التاريخ</th>
                                        <th>المبلغ</th>
                                        <th>ملاحظات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($payments as $payment)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $payment->payment_date->format('Y-m-d') }}</td>
                                            <td class="text-success fw-bold">{{ number_format($payment->amount, 2) }}</td>
                                            <td class="text-muted">{{ $payment->notes ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr class="fw-bold">
                                        <td colspan="2">الإجمالي</td>
                                        <td class="text-success">{{ number_format($payments->sum('amount'), 2) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modals تفاصيل كل فاتورة --}}
    @foreach($customer->invoices as $invoice)
        <div class="modal fade" id="invoiceModal-{{ $invoice->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-file-earmark-text"></i> {{ $invoice->invoice_number }} - {{ $invoice->invoice_date->format('Y-m-d') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>المنتج</th>
                                        <th>سعر الوحدة</th>
                                        <th>الكمية</th>
                                        <th>الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->items as $item)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $item->product_name }}</td>
                                            <td>{{ number_format($item->unit_price, 2) }}</td>
                                            <td>{{ $item->quantity }}</td>
                                            <td class="fw-bold">{{ number_format($item->line_total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr class="fw-bold">
                                        <td colspan="4">المجموع</td>
                                        <td>{{ number_format($invoice->subtotal, 2) }}</td>
                                    </tr>
                                    @if($invoice->down_payment > 0)
                                        <tr>
                                            <td colspan="4">المقدم</td>
                                            <td class="text-success">{{ number_format($invoice->down_payment, 2) }}</td>
                                        </tr>
                                    @endif
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <div>
                            @if($invoice->share_token)
                                <a href="{{ route('invoice.public', $invoice->share_token) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-link-45deg"></i> الصفحة العامة
                                </a>
                            @endif
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إغلاق</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
