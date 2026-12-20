<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>كشف حساب - {{ $customer->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .statement-header {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            color: #fff;
            padding: 2rem 0;
        }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .statement-header { background: #343a40 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .shadow-sm { box-shadow: none !important; }
        }
    </style>
</head>
<body>
    <div class="statement-header">
        <div class="container">
            <h2 class="mb-1">{{ $customer->user->shop_name ?? 'ورشة' }}</h2>
            <p class="mb-0 opacity-75">كشف حساب - {{ $customer->name }}</p>
        </div>
    </div>

    <div class="container my-4">
        {{-- ملخص الحساب --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <small class="text-muted d-block">إجمالي الفواتير</small>
                        <span class="fw-bold fs-5">{{ number_format($totalInvoices, 2) }}</span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">إجمالي المدفوع</small>
                        <span class="fw-bold fs-5 text-success">{{ number_format($totalPaid, 2) }}</span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">المتبقي</small>
                        <span class="fw-bold fs-5 text-danger">{{ number_format($totalRemaining, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- كل الأصناف --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0">الأصناف</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>التاريخ</th>
                                <th>المنتج</th>
                                <th>سعر الوحدة</th>
                                <th>الكمية</th>
                                <th>الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($customer->invoices->sortBy('invoice_date') as $invoice)
                                @foreach($invoice->items as $item)
                                    <tr>
                                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                        <td>{{ $item->product_name }}</td>
                                        <td>{{ number_format($item->unit_price, 2) }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td class="fw-bold">{{ number_format($item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr class="fw-bold">
                                <td colspan="4">المجموع</td>
                                <td>{{ number_format($totalInvoices, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- سجل المدفوعات --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0">المدفوعات</h6>
            </div>
            <div class="card-body p-0">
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
                            @php $paymentIndex = 0; @endphp
                            @foreach($customer->invoices->sortBy('invoice_date') as $invoice)
                                @if($invoice->down_payment > 0)
                                    @php $paymentIndex++; @endphp
                                    <tr>
                                        <td>{{ $paymentIndex }}</td>
                                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                        <td class="text-success fw-bold">{{ number_format($invoice->down_payment, 2) }}</td>
                                        <td class="text-muted">مقدم {{ $invoice->invoice_number }}</td>
                                    </tr>
                                @endif
                            @endforeach
                            @foreach($payments as $payment)
                                @php $paymentIndex++; @endphp
                                <tr>
                                    <td>{{ $paymentIndex }}</td>
                                    <td>{{ $payment->payment_date->format('Y-m-d') }}</td>
                                    <td class="text-success fw-bold">{{ number_format($payment->amount, 2) }}</td>
                                    <td class="text-muted">{{ $payment->notes ?? '-' }}</td>
                                </tr>
                            @endforeach
                            @if($paymentIndex === 0)
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">لا توجد مدفوعات</td>
                                </tr>
                            @endif
                        </tbody>
                        @if($paymentIndex > 0)
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <td colspan="2">إجمالي المدفوع</td>
                                    <td class="text-success">{{ number_format($totalPaid, 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        {{-- زرار طباعة --}}
        <div class="text-center mt-4 mb-5 no-print">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                طباعة كشف الحساب
            </button>
        </div>
    </div>
</body>
</html>
