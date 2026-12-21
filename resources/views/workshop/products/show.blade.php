@extends('layouts.workshop')

@php
    $stock = (int) $product->stock_quantity;
    [$stockTone, $stockLabel] = $stock <= 0 ? ['danger', 'نفد المخزون'] : ($stock <= 5 ? ['warning', 'مخزون قليل'] : ['success', 'متوفر']);
    $reasons = ['purchase' => 'شراء', 'sale' => 'بيع', 'adjustment' => 'تعديل يدوي', 'return' => 'مرتجع'];
@endphp

@section('page-title')
    <div class="page-heading">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h4 class="mb-0">{{ $product->name }}</h4>
            @if($product->is_active)
                <span class="badge bg-success-subtle text-success-emphasis">نشط</span>
            @else
                <span class="badge bg-secondary-subtle text-secondary-emphasis">غير نشط</span>
            @endif
        </div>
        <div class="text-muted small mt-1">
            <a href="{{ route('workshop.products.index') }}" class="text-muted text-decoration-none"><i class="bi bi-arrow-right"></i> المنتجات</a>
            @if($product->sku) · كود {{ $product->sku }} @endif
        </div>
    </div>
@endsection

@section('page-actions')
    <a href="{{ route('workshop.products.edit', $product) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> تعديل</a>
    @if($product->track_stock)
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addStockModal">
            <i class="bi bi-plus-circle"></i> إضافة مخزون
        </button>
    @endif
@endsection

@section('content')
    {{-- Key numbers --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-tag"></i></div>
                    <div>
                        <div class="text-muted small">سعر الوحدة</div>
                        <div class="fs-4 fw-bold">{{ money($product->price) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    @if($product->track_stock)
                        <div class="stat-icon bg-{{ $stockTone }} bg-opacity-10 text-{{ $stockTone }}"><i class="bi bi-box-seam"></i></div>
                        <div>
                            <div class="text-muted small">المخزون الحالي</div>
                            <div class="fs-4 fw-bold">{{ number_format($stock) }} <small class="text-muted fs-6 fw-normal">وحدة</small></div>
                            <span class="badge bg-{{ $stockTone }}-subtle text-{{ $stockTone }}-emphasis">{{ $stockLabel }}</span>
                        </div>
                    @else
                        <div class="stat-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-infinity"></i></div>
                        <div>
                            <div class="text-muted small">المخزون</div>
                            <div class="fw-semibold">غير متتبع</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-cart-check"></i></div>
                    <div>
                        <div class="text-muted small">الكمية المباعة</div>
                        <div class="fs-4 fw-bold">{{ number_format($sales['quantity']) }} <small class="text-muted fs-6 fw-normal">وحدة</small></div>
                        <div class="text-muted small">في {{ $sales['invoices'] }} {{ $sales['invoices'] === 1 ? 'فاتورة' : 'فواتير' }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                    <div>
                        <div class="text-muted small">إجمالي المبيعات</div>
                        <div class="fs-4 fw-bold">{{ money($sales['amount']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Product details --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-info-circle"></i> بيانات المنتج</h6></div>
                <div class="card-body">
                    <dl class="product-facts mb-0">
                        <dt>الاسم</dt><dd>{{ $product->name }}</dd>
                        <dt>الكود</dt><dd>{!! $product->sku ? e($product->sku) : '<span class="text-muted">غير محدد</span>' !!}</dd>
                        <dt>الحالة</dt>
                        <dd>
                            @if($product->is_active)
                                <span class="badge bg-success-subtle text-success-emphasis">نشط</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">غير نشط</span>
                            @endif
                        </dd>
                        <dt>تتبع المخزون</dt><dd>{{ $product->track_stock ? 'مفعّل' : 'غير مفعّل' }}</dd>
                        <dt>أضيف في</dt><dd>{{ $product->created_at?->format('Y-m-d') }}</dd>
                    </dl>
                    <div class="mt-3">
                        <div class="text-muted small mb-1">الوصف</div>
                        <div class="product-desc">{!! $product->description ? nl2br(e($product->description)) : '<span class="text-muted">لا يوجد وصف</span>' !!}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Invoices --}}
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-receipt"></i> فواتير فيها المنتج</h6>
                    <span class="badge bg-light text-dark border">{{ $sales['invoices'] }}</span>
                </div>
                <div class="card-body p-0">
                    @if($invoices->isEmpty())
                        <div class="empty-state">
                            <i class="bi bi-receipt"></i>
                            <div>لسه مفيش فواتير فيها المنتج ده</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>الفاتورة</th>
                                        <th>العميل</th>
                                        <th class="text-center">الكمية</th>
                                        <th>قيمة المنتج</th>
                                        <th>الحالة</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoices as $row)
                                        @php $inv = $row->invoice; @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $inv->invoice_number }}</div>
                                                <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($inv->invoice_date)->format('Y-m-d') }}</div>
                                            </td>
                                            <td>
                                                @if($inv->customer)
                                                    <a href="{{ route('workshop.customers.show', $inv->customer) }}" class="text-decoration-none">{{ $inv->customer->name }}</a>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ $row->quantity }}</td>
                                            <td class="fw-semibold">{{ money($row->amount) }}</td>
                                            <td>
                                                @if($inv->status === 'paid')
                                                    <span class="badge bg-success-subtle text-success-emphasis">مدفوعة</span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis">نشطة</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                @if($inv->share_token)
                                                    <a href="{{ route('invoice.public', $inv->share_token) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="عرض الفاتورة"><i class="bi bi-box-arrow-up-left"></i></a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Stock movements --}}
        @if($product->track_stock)
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-clock-history"></i> حركات المخزون</h6>
                    <span class="text-muted small">آخر 20 حركة</span>
                </div>
                <div class="card-body p-0">
                    @if($movements->isEmpty())
                        <div class="empty-state">
                            <i class="bi bi-arrow-left-right"></i>
                            <div>لسه مفيش حركات مخزون</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>الحركة</th>
                                        <th class="text-center">الكمية</th>
                                        <th class="text-center">الرصيد بعدها</th>
                                        <th>المرجع</th>
                                        <th>ملاحظات</th>
                                        <th>التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($movements as $m)
                                        @php $in = $m->type === 'in'; @endphp
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="move-icon move-{{ $in ? 'in' : 'out' }}"><i class="bi bi-arrow-{{ $in ? 'down' : 'up' }}"></i></span>
                                                    <div>
                                                        <div class="fw-semibold">{{ $in ? 'وارد' : 'صادر' }}</div>
                                                        <div class="text-muted small">{{ $reasons[$m->reason] ?? $m->reason }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center fw-bold {{ $in ? 'text-success' : 'text-danger' }}" dir="ltr">{{ $in ? '+' : '−' }}{{ $m->quantity }}</td>
                                            <td class="text-center">{{ $m->balance_after }}</td>
                                            <td>{!! $m->reference ? '<span class="badge bg-light text-dark border">' . e($m->reference) . '</span>' : '<span class="text-muted">-</span>' !!}</td>
                                            <td class="text-muted">{{ $m->notes ?: '-' }}</td>
                                            <td>
                                                <div>{{ $m->created_at->format('Y-m-d') }}</div>
                                                <div class="text-muted small">{{ $m->created_at->timezone('Africa/Cairo')->format('h:i A') }}</div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Modal إضافة مخزون (same design as the quick-add modal on the products list) --}}
    @if($product->track_stock)
    <div class="modal fade" id="addStockModal" tabindex="-1" aria-labelledby="addStockTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('workshop.products.add-stock', $product) }}" method="POST" id="addStockForm">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="addStockTitle">إضافة كمية</h5>
                            <div class="text-muted small">{{ $product->name }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="addStockQty">الكمية المضافة <span class="text-danger">*</span></label>
                        <div class="qty-stepper">
                            <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="إنقاص"><i class="bi bi-dash-lg"></i></button>
                            <input type="number" class="form-control text-center" id="addStockQty" name="quantity" min="1" value="1" required>
                            <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="زيادة"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div class="qty-chips mt-2">
                            <button type="button" class="btn btn-sm btn-light" data-set="5">5</button>
                            <button type="button" class="btn btn-sm btn-light" data-set="10">10</button>
                            <button type="button" class="btn btn-sm btn-light" data-set="25">25</button>
                            <button type="button" class="btn btn-sm btn-light" data-set="50">50</button>
                        </div>

                        <div class="stock-preview mt-3">
                            <div><span class="text-muted small">المخزون الحالي</span><div class="fw-bold fs-5">{{ $product->stock_quantity }}</div></div>
                            <i class="bi bi-arrow-left text-muted"></i>
                            <div><span class="text-muted small">بعد الإضافة</span><div class="fw-bold fs-5 text-success" id="addStockAfter">{{ $product->stock_quantity + 1 }}</div></div>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-5">
                                <label class="form-label" for="addStockReason">السبب</label>
                                <select class="form-select" id="addStockReason" name="reason" required>
                                    <option value="purchase">شراء</option>
                                    <option value="return">مرتجع</option>
                                    <option value="adjustment">تعديل يدوي</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label" for="addStockNotes">ملاحظات</label>
                                <input type="text" class="form-control" id="addStockNotes" name="notes" placeholder="اختياري">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle"></i> إضافة للمخزون</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endsection

@section('scripts')
    @if($product->track_stock)
    <script>
        (function () {
            const modal = document.getElementById('addStockModal');
            const form = document.getElementById('addStockForm');
            const qty = document.getElementById('addStockQty');
            const after = document.getElementById('addStockAfter');
            const current = {{ (int) $product->stock_quantity }};
            const sync = () => { after.textContent = current + Math.max(parseInt(qty.value, 10) || 0, 0); };

            modal.addEventListener('show.bs.modal', () => { qty.value = 1; sync(); });
            modal.addEventListener('shown.bs.modal', () => { qty.focus(); qty.select(); });
            qty.addEventListener('input', sync);
            modal.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => {
                qty.value = Math.max((parseInt(qty.value, 10) || 0) + parseInt(b.dataset.step, 10), 1); sync();
            }));
            modal.querySelectorAll('[data-set]').forEach(b => b.addEventListener('click', () => {
                qty.value = parseInt(b.dataset.set, 10); sync();
            }));
            form.addEventListener('submit', () => form.querySelector('[type=submit]').disabled = true);
        })();
    </script>
    @endif
@endsection
