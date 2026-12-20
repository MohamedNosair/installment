<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>فاتورة {{ $invoice->invoice_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .invoice-header {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            color: #fff;
            padding: 2rem 0;
        }
        .badge-paid { background-color: #198754; }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-overdue { background-color: #dc3545; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .invoice-header { background: #343a40 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .shadow-sm { box-shadow: none !important; }
        }
    </style>
</head>
<body>
    <div class="invoice-header">
        <div class="container">
            <h2 class="mb-1">{{ $invoice->user->shop_name ?? 'ورشة' }}</h2>
            <p class="mb-0 opacity-75">فاتورة {{ $invoice->invoice_number }}</p>
        </div>
    </div>

    <div class="container my-4">
        <div class="row g-3">
            {{-- بيانات الفاتورة --}}
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="text-muted mb-3">بيانات الفاتورة</h6>
                        <table class="table table-borderless table-sm mb-0">
                            <tr>
                                <th class="text-muted" style="width: 40%;">رقم الفاتورة</th>
                                <td class="fw-bold">{{ $invoice->invoice_number }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">التاريخ</th>
                                <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">طريقة الدفع</th>
                                <td>
                                    @if($invoice->payment_method === 'cash')
                                        كاش
                                    @else
                                        أقساط ({{ $invoice->num_months }} شهر)
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="text-muted mb-3">بيانات العميل</h6>
                        <p class="fw-bold mb-0">{{ $invoice->customer->name }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- جدول الأصناف --}}
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body p-0">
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
                            @foreach($invoice->items as $i => $item)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $item->product_name }}</td>
                                    <td>{{ number_format($item->unit_price, 2) }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="fw-bold">{{ number_format($item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ملخص المبالغ --}}
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <small class="text-muted d-block">المجموع</small>
                        <span class="fw-bold fs-5">{{ number_format($invoice->subtotal, 2) }}</span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">المقدم</small>
                        <span class="fw-bold fs-5 text-success">{{ number_format($invoice->down_payment, 2) }}</span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">المتبقي</small>
                        <span class="fw-bold fs-5 text-danger">{{ number_format($invoice->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- جدول الأقساط --}}
        @if($invoice->installments->count() > 0)
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0">الأقساط</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>المبلغ</th>
                                    <th>تاريخ الاستحقاق</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invoice->installments as $i => $installment)
                                    <tr class="{{ $installment->status === 'paid' ? 'table-success' : '' }}">
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ number_format($installment->total_amount, 2) }}</td>
                                        <td>{{ $installment->due_date->format('Y-m-d') }}</td>
                                        <td>
                                            @if($installment->status === 'paid')
                                                <span class="badge badge-paid">مدفوع</span>
                                            @elseif($installment->status === 'overdue')
                                                <span class="badge badge-overdue">متأخر</span>
                                            @else
                                                <span class="badge badge-pending">قيد الانتظار</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- زرار طباعة --}}
        <div class="text-center mt-4 mb-5 no-print">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                طباعة الفاتورة
            </button>
        </div>
    </div>
</body>
</html>
