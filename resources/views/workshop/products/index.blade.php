@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-box-seam"></i> إدارة المنتجات</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h6 class="mb-0">قائمة المنتجات</h6>
                <form method="GET" action="{{ route('workshop.products.index') }}" id="productSearch">
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                               placeholder="ابحث باسم المنتج أو الكود..." autocomplete="off" aria-label="بحث في المنتجات">
                        @if(request('search'))
                            <a href="{{ route('workshop.products.index') }}" class="search-clear" aria-label="مسح البحث"><i class="bi bi-x-circle-fill"></i></a>
                        @endif
                    </div>
                </form>
            </div>
            <a href="{{ route('workshop.products.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة منتج
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>السعر</th>
                            <th>الكود</th>
                            <th>المخزون</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td>{{ $product->id }}</td>
                                <td>
                                    <a href="{{ route('workshop.products.show', $product) }}" class="text-decoration-none fw-semibold">
                                        {{ $product->name }}
                                    </a>
                                </td>
                                <td>{{ money($product->price) }}</td>
                                <td>{{ $product->sku ?? '-' }}</td>
                                <td>
                                    @if($product->track_stock)
                                        <div class="stock-cell">
                                            @if($product->stock_quantity > 0)
                                                <span class="badge bg-success">{{ $product->stock_quantity }}</span>
                                            @else
                                                <span class="badge bg-danger">نفد</span>
                                            @endif
                                            <button type="button" class="btn-add-stock" title="إضافة كمية"
                                                    data-bs-toggle="modal" data-bs-target="#quickStockModal"
                                                    data-url="{{ route('workshop.products.add-stock', $product) }}"
                                                    data-name="{{ $product->name }}"
                                                    data-stock="{{ $product->stock_quantity }}">
                                                <i class="bi bi-plus-lg"></i>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($product->is_active)
                                        <span class="badge bg-success">نشط</span>
                                    @else
                                        <span class="badge bg-secondary">غير نشط</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('workshop.products.show', $product) }}" class="btn btn-sm btn-outline-info" title="عرض"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('workshop.products.edit', $product) }}" class="btn btn-sm btn-outline-warning" title="تعديل"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('workshop.products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا المنتج؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    @if(request('search'))
                                        <i class="bi bi-search fs-2 d-block mb-2"></i>
                                        <p class="mb-2">مفيش منتجات مطابقة لـ "{{ request('search') }}"</p>
                                        <a href="{{ route('workshop.products.index') }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-arrow-counterclockwise"></i> عرض كل المنتجات
                                        </a>
                                    @else
                                        لا توجد منتجات بعد
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($products->hasPages())
            <div class="card-footer bg-white">{{ $products->links() }}</div>
        @endif
    </div>
    {{-- إضافة كمية سريعة لأي صنف --}}
    <div class="modal fade" id="quickStockModal" tabindex="-1" aria-labelledby="quickStockTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="quickStockForm">
                    @csrf
                    <input type="hidden" name="return_back" value="1">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="quickStockTitle">إضافة كمية</h5>
                            <div class="text-muted small" id="quickStockName"></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="quickStockQty">الكمية المضافة <span class="text-danger">*</span></label>
                        <div class="qty-stepper">
                            <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="إنقاص"><i class="bi bi-dash-lg"></i></button>
                            <input type="number" class="form-control text-center" id="quickStockQty" name="quantity" min="1" value="1" required>
                            <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="زيادة"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div class="qty-chips mt-2">
                            <button type="button" class="btn btn-sm btn-light" data-set="5">5</button>
                            <button type="button" class="btn btn-sm btn-light" data-set="10">10</button>
                            <button type="button" class="btn btn-sm btn-light" data-set="25">25</button>
                            <button type="button" class="btn btn-sm btn-light" data-set="50">50</button>
                        </div>

                        <div class="stock-preview mt-3">
                            <div><span class="text-muted small">المخزون الحالي</span><div class="fw-bold fs-5" id="quickStockNow">0</div></div>
                            <i class="bi bi-arrow-left text-muted"></i>
                            <div><span class="text-muted small">بعد الإضافة</span><div class="fw-bold fs-5 text-success" id="quickStockAfter">1</div></div>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-5">
                                <label class="form-label" for="quickStockReason">السبب</label>
                                <select class="form-select" id="quickStockReason" name="reason" required>
                                    <option value="purchase">شراء</option>
                                    <option value="return">مرتجع</option>
                                    <option value="adjustment">تعديل يدوي</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label" for="quickStockNotes">ملاحظات</label>
                                <input type="text" class="form-control" id="quickStockNotes" name="notes" placeholder="اختياري">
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
@endsection

@section('scripts')
    <script>
        // Search as you type (after a short pause).
        (function () {
            const form = document.getElementById('productSearch');
            const input = form?.querySelector('input[name=search]');
            if (!input) return;
            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => form.submit(), 500);
            });
            if (input.value) { input.focus(); input.setSelectionRange(input.value.length, input.value.length); }
        })();
    </script>

    <script>
        // Quick add-stock modal: one modal shared by every product row.
        (function () {
            const modal = document.getElementById('quickStockModal');
            const form = document.getElementById('quickStockForm');
            const qty = document.getElementById('quickStockQty');
            const now = document.getElementById('quickStockNow');
            const after = document.getElementById('quickStockAfter');
            let current = 0;
            const sync = () => { const q = Math.max(parseInt(qty.value, 10) || 0, 0); after.textContent = current + q; };

            modal.addEventListener('show.bs.modal', e => {
                const btn = e.relatedTarget;
                form.action = btn.dataset.url;
                document.getElementById('quickStockName').textContent = btn.dataset.name;
                current = parseInt(btn.dataset.stock, 10) || 0;
                now.textContent = current;
                qty.value = 1;
                document.getElementById('quickStockNotes').value = '';
                sync();
            });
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
@endsection
