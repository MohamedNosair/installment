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
                                    . "إجمالي: " . money($totalInv) . "\n"
                                    . "المدفوع: " . money($totalPaidCalc) . "\n"
                                    . "المتبقي: " . money($totalRem) . "\n\n"
                                    . "لمشاهدة التفاصيل:\n{$statementUrl}";
                                $waUrl = "https://wa.me/{$phone}?text=" . urlencode($waMsg);
                            @endphp
                            <a href="{{ $statementUrl }}" target="_blank" class="btn btn-success btn-sm" title="افتح كشف الحساب وابعته للعميل كصورة">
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
                            المتبقي: <strong class="text-danger">{{ money($totalRemainingAll) }}</strong>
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
            {{-- ملخص حساب العميل --}}
            @php
                $invTotal = $customer->invoices->sum('subtotal');
                $invPaid = $customer->invoices->sum(fn($inv) => $inv->down_payment + $inv->paid_amount);
                $invRemaining = $customer->invoices->sum(fn($inv) => $inv->remaining);
                $paidPct = $invTotal > 0 ? round($invPaid / $invTotal * 100) : 0;
            @endphp
            @if($customer->invoices->count() > 0)
                <div class="card mb-3">
                    <div class="card-header"><h6 class="mb-0">ملخص حساب العميل</h6><div class="text-muted small fw-normal">المدفوع والمتبقي من كل فواتيره</div></div>
                    <div class="card-body">
                        <div class="donut-summary">
                            <div class="donut-wrap">
                                <canvas id="paidDonut" role="img" aria-label="المدفوع {{ money($invPaid) }} والمتبقي {{ money($invRemaining) }}"></canvas>
                                <div class="donut-center">
                                    <div class="donut-value">{{ $paidPct }}<span>%</span></div>
                                    <div class="donut-label">نسبة السداد</div>
                                </div>
                            </div>
                            <div class="donut-legend">
                                <div class="legend-row">
                                    <span class="legend-key"><span class="dot" style="background:#257de0"></span> المدفوع</span>
                                    <span class="legend-val">{{ money($invPaid) }}</span>
                                </div>
                                <div class="legend-row">
                                    <span class="legend-key"><span class="dot" style="background:#f47230"></span> المتبقي</span>
                                    <span class="legend-val">{{ money($invRemaining) }}</span>
                                </div>
                                <div class="legend-row legend-total">
                                    <span class="legend-key">الإجمالي</span>
                                    <span class="legend-val">{{ money($invTotal) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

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
                                        <td>{{ money($invoice->subtotal) }}</td>
                                        <td class="text-success">{{ money($invoice->down_payment + $invoice->paid_amount) }}</td>
                                        <td class="text-danger fw-bold">{{ money($invoice->remaining) }}</td>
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
                                        <td>{{ money($customer->invoices->sum('subtotal')) }}</td>
                                        <td class="text-success">{{ money($customer->invoices->sum(fn($inv) => $inv->down_payment + $inv->paid_amount)) }}</td>
                                        <td class="text-danger">{{ money($customer->invoices->sum(fn($inv) => $inv->remaining)) }}</td>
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
                                            <td class="text-success fw-bold">{{ money($payment->amount) }}</td>
                                            <td class="text-muted">{{ $payment->notes ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr class="fw-bold">
                                        <td colspan="2">الإجمالي</td>
                                        <td class="text-success">{{ money($payments->sum('amount')) }}</td>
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
                                            <td>{{ money($item->unit_price) }}</td>
                                            <td>{{ $item->quantity }}</td>
                                            <td class="fw-bold">{{ money($item->line_total) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr class="fw-bold">
                                        <td colspan="4">المجموع</td>
                                        <td>{{ money($invoice->subtotal) }}</td>
                                    </tr>
                                    @if($invoice->down_payment > 0)
                                        <tr>
                                            <td colspan="4">المقدم</td>
                                            <td class="text-success">{{ money($invoice->down_payment) }}</td>
                                        </tr>
                                    @endif
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <div>
                            @if($invoice->share_token)
                                <a href="{{ route('invoice.public', $invoice->share_token) }}" target="_blank" class="btn btn-sm btn-success">
                                    <i class="bi bi-whatsapp"></i> ابعت للعميل كصورة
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

@section('scripts')
    @if($customer->invoices->count() > 0)
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
        <script src="{{ asset('js/charts.js') }}?v=6"></script>
        <script>
            renderDonutChart('paidDonut', {
                money: true,
                slices: [
                    { label: 'المدفوع', value: {{ round((float) $invPaid, 2) }}, color: '#257de0' },
                    { label: 'المتبقي', value: {{ round((float) $invRemaining, 2) }}, color: '#f47230' },
                ],
            });
        </script>
    @endif
@endsection
