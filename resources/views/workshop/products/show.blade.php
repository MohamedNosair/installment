@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-box-seam"></i> {{ $product->name }}</h4>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">بيانات المنتج</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr><th class="text-muted">الاسم</th><td>{{ $product->name }}</td></tr>
                        <tr><th class="text-muted">السعر</th><td>{{ number_format($product->price, 2) }}</td></tr>
                        <tr><th class="text-muted">الكود</th><td>{{ $product->sku ?? '-' }}</td></tr>
                        <tr>
                            <th class="text-muted">الحالة</th>
                            <td>
                                @if($product->is_active)
                                    <span class="badge bg-success">نشط</span>
                                @else
                                    <span class="badge bg-secondary">غير نشط</span>
                                @endif
                            </td>
                        </tr>
                        <tr><th class="text-muted">الوصف</th><td>{{ $product->description ?? '-' }}</td></tr>
                        @if($product->track_stock)
                            <tr>
                                <th class="text-muted">المخزون</th>
                                <td>
                                    @if($product->stock_quantity > 0)
                                        <span class="badge bg-success fs-6">{{ $product->stock_quantity }} وحدة</span>
                                    @else
                                        <span class="badge bg-danger fs-6">نفد المخزون</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('workshop.products.edit', $product) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> تعديل</a>
                        @if($product->track_stock)
                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addStockModal">
                                <i class="bi bi-plus-circle"></i> إضافة مخزون
                            </button>
                        @endif
                        <a href="{{ route('workshop.products.index') }}" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-right"></i> رجوع</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">فواتير مرتبطة بالمنتج</h6>
                </div>
                <div class="card-body p-0">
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
                                @forelse($product->invoiceItems as $item)
                                    <tr>
                                        <td class="fw-bold">{{ $item->invoice->invoice_number }}</td>
                                        <td>{{ $item->invoice->customer->name }}</td>
                                        <td>{{ number_format($item->line_total, 2) }}</td>
                                        <td>
                                            @if($item->invoice->status === 'paid')
                                                <span class="badge bg-success">مدفوعة</span>
                                            @else
                                                <span class="badge bg-warning text-dark">نشطة</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('workshop.customers.show', $item->invoice->customer) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">لا توجد فواتير مرتبطة بهذا المنتج</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        {{-- سجل حركات المخزون --}}
        @if($product->track_stock)
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-clock-history"></i> سجل حركات المخزون</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>التاريخ</th>
                                    <th>النوع</th>
                                    <th>الكمية</th>
                                    <th>السبب</th>
                                    <th>المرجع</th>
                                    <th>ملاحظات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($product->stockMovements()->latest()->take(20)->get() as $movement)
                                    <tr>
                                        <td>{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            @if($movement->type === 'in')
                                                <span class="badge bg-success">وارد</span>
                                            @else
                                                <span class="badge bg-danger">صادر</span>
                                            @endif
                                        </td>
                                        <td>{{ $movement->quantity }}</td>
                                        <td>
                                            @switch($movement->reason)
                                                @case('purchase') شراء @break
                                                @case('sale') بيع @break
                                                @case('adjustment') تعديل @break
                                                @case('return') مرتجع @break
                                            @endswitch
                                        </td>
                                        <td>{{ $movement->reference ?? '-' }}</td>
                                        <td>{{ $movement->notes ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">لا توجد حركات مخزون بعد</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Modal إضافة مخزون --}}
    @if($product->track_stock)
    <div class="modal fade" id="addStockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('workshop.products.add-stock', $product) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">إضافة مخزون: {{ $product->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">الكمية <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="quantity" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">السبب <span class="text-danger">*</span></label>
                            <select class="form-select" name="reason" required>
                                <option value="purchase">شراء</option>
                                <option value="return">مرتجع</option>
                                <option value="adjustment">تعديل يدوي</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ملاحظات</label>
                            <input type="text" class="form-control" name="notes">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-success">إضافة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endsection
