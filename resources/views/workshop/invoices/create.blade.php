@extends('layouts.workshop')

@php
    $customerList = $customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'address' => $c->address])->values();
    $productList = $products->map(fn ($p) => [
        'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => (float) $p->price,
        'track' => (bool) $p->track_stock, 'stock' => (int) $p->stock_quantity,
    ])->values();
    $oldItems = collect(old('items', []))->map(fn ($i) => [
        'product_id' => (int) ($i['product_id'] ?? 0), 'unit_price' => $i['unit_price'] ?? null, 'quantity' => (int) ($i['quantity'] ?? 1),
    ])->filter(fn ($i) => $i['product_id'])->values();
    $backUrl = url()->previous() !== url()->current() ? url()->previous() : route('workshop.invoices.index');
@endphp

@section('page-title')
    <div class="page-heading">
        <h4 class="mb-0">فاتورة جديدة</h4>
        <div class="text-muted small mt-1">اختار العميل، ضيف الأصناف، واكتب المقدم لو فيه</div>
    </div>
@endsection

@section('page-actions')
    <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i> إلغاء</a>
@endsection

@section('content')
    <form action="{{ route('workshop.invoices.store') }}" method="POST" id="invoice-form" novalidate>
        @csrf
        <input type="hidden" name="payment_method" value="installments">
        <input type="hidden" name="num_months" value="1">
        <input type="hidden" name="redirect_back" value="{{ $backUrl }}">

        <div class="row g-3">
            <div class="col-lg-8">
                {{-- 1. Customer --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="step-title"><span class="step-no">1</span> العميل</div>

                        <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $selectedCustomerId) }}">

                        <div id="customerPicker" class="picker combo">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control combo-input @error('customer_id') is-invalid @enderror" id="customerSearch" placeholder="اختار العميل أو اكتب اسمه أو رقمه..." autocomplete="off" role="combobox" aria-expanded="false" aria-controls="customerResults" aria-autocomplete="list">
                                <button type="button" class="btn combo-btn" id="customerClear" aria-label="مسح الاختيار" hidden><i class="bi bi-x-lg"></i></button>
                                <button type="button" class="btn combo-btn" id="customerToggle" aria-label="عرض كل العملاء" tabindex="-1"><i class="bi bi-chevron-down"></i></button>
                                <button type="button" class="btn btn-outline-primary" id="newCustomerBtn" data-bs-toggle="modal" data-bs-target="#newCustomerModal"><i class="bi bi-person-plus"></i> <span class="d-none d-sm-inline">عميل جديد</span></button>
                            </div>
                            <div class="picker-menu" id="customerResults" role="listbox" hidden></div>
                        </div>
                        <div class="combo-meta" id="customerMeta" hidden></div>
                        <div class="field-error" id="customerError" hidden><i class="bi bi-exclamation-circle"></i> اختار العميل الأول</div>
                    </div>
                </div>

                {{-- 2. Items --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="step-title"><span class="step-no">2</span> الأصناف</div>

                        <div id="productPicker" class="picker">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                                <input type="text" class="form-control" id="productSearch" placeholder="دوّر على منتج بالاسم أو الكود واضغط Enter..." autocomplete="off" role="combobox" aria-expanded="false" aria-controls="productResults">
                            </div>
                            <div class="picker-menu" id="productResults" role="listbox" hidden></div>
                        </div>

                        @if($products->isNotEmpty())
                            <div class="product-chips mt-2" id="productChips">
                                @foreach($productList->take(8) as $p)
                                    <button type="button" class="product-chip" data-id="{{ $p['id'] }}" @disabled($p['track'] && $p['stock'] <= 0)>
                                        <span class="name">{{ $p['name'] }}</span>
                                        <span class="price">{{ money($p['price']) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-warning mt-3 mb-0 small">مفيش منتجات في الفرع ده. <a href="{{ route('workshop.products.create') }}">ضيف منتج</a> الأول.</div>
                        @endif

                        <div class="items-list mt-3" id="itemsList"></div>
                        <div class="items-empty" id="itemsEmpty">
                            <i class="bi bi-cart-plus"></i>
                            <div>لسه ما ضفتش أصناف</div>
                            <div class="small">دوّر على المنتج فوق أو دوس على واحد من المنتجات</div>
                        </div>
                        <div class="field-error" id="itemsError" hidden><i class="bi bi-exclamation-circle"></i> <span></span></div>
                    </div>
                </div>

                {{-- Extra details --}}
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-5">
                                <label for="invoice_date" class="form-label">تاريخ الفاتورة</label>
                                <input type="date" class="form-control @error('invoice_date') is-invalid @enderror" id="invoice_date" name="invoice_date" value="{{ old('invoice_date', now('Africa/Cairo')->format('Y-m-d')) }}" required>
                            </div>
                            <div class="col-sm-7">
                                <label for="notes" class="form-label">ملاحظات <span class="text-muted small">(اختياري)</span></label>
                                <input type="text" class="form-control" id="notes" name="notes" value="{{ old('notes') }}" placeholder="أي ملاحظة تظهر على الفاتورة">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Summary --}}
            <div class="col-lg-4">
                <div class="card invoice-summary">
                    <div class="card-body">
                        <div class="step-title"><span class="step-no">3</span> الحساب</div>

                        <div class="sum-row"><span>عدد الأصناف</span><span id="sumCount">0</span></div>
                        <div class="sum-row"><span>إجمالي الفاتورة</span><span class="fw-bold" id="sumTotal">0.00 ج.م</span></div>

                        <label for="down_payment" class="form-label mt-3 mb-1">المقدم <span class="text-muted small">(اختياري)</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" inputmode="decimal" class="form-control @error('down_payment') is-invalid @enderror" id="down_payment" name="down_payment" value="{{ old('down_payment') ?: '' }}" placeholder="0">
                            <span class="input-group-text">ج.م</span>
                        </div>
                        <div class="qty-chips mt-2" id="downChips">
                            <button type="button" class="btn btn-sm btn-light" data-pct="0">بدون</button>
                            <button type="button" class="btn btn-sm btn-light" data-pct="25">25%</button>
                            <button type="button" class="btn btn-sm btn-light" data-pct="50">50%</button>
                        </div>
                        <div class="field-error" id="downError" hidden><i class="bi bi-exclamation-circle"></i> المقدم لازم يكون أقل من إجمالي الفاتورة</div>

                        <div class="sum-remaining">
                            <div class="label">المتبقي على العميل</div>
                            <div class="value" id="sumRemaining">0.00 ج.م</div>
                            <div class="small opacity-75" id="sumDue"></div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 mt-3" id="saveBtn">
                            <i class="bi bi-check2-circle"></i> حفظ الفاتورة
                        </button>
                        <div class="text-muted small text-center mt-2"><kbd>Ctrl</kbd> + <kbd>Enter</kbd> للحفظ</div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Quick add customer: saves without leaving the invoice --}}
    <div class="modal fade" id="newCustomerModal" tabindex="-1" aria-labelledby="newCustomerTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="newCustomerForm" action="{{ route('workshop.customers.store') }}" method="POST" novalidate>
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="newCustomerTitle">عميل جديد</h5>
                            <div class="text-muted small">بعد الحفظ هيتختار في الفاتورة على طول، والأصناف اللي ضفتها هتفضل زي ما هي</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger small py-2" id="ncError" hidden></div>
                        <div class="mb-3">
                            <label class="form-label" for="nc_name">الاسم <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="nc_name" name="name" required maxlength="255" placeholder="اسم العميل">
                                <div class="invalid-feedback" data-for="name"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="nc_phone">التليفون <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" class="form-control" id="nc_phone" name="phone" required maxlength="20" dir="ltr" placeholder="01xxxxxxxxx">
                                <div class="invalid-feedback" data-for="phone"></div>
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="nc_address">العنوان <span class="text-muted small">(اختياري)</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" class="form-control" id="nc_address" name="address" maxlength="500" placeholder="المدينة - المنطقة">
                                <div class="invalid-feedback" data-for="address"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary" id="ncSave"><i class="bi bi-check2-circle"></i> حفظ واختيار العميل</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    const customers = @json($customerList);
    const products = @json($productList);
    const oldItems = @json($oldItems);

    const $ = id => document.getElementById(id);
    const fmt = v => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v) + ' ج.م';
    const norm = s => (s || '').toString().toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).trim();
    const esc = s => (s ?? '').toString().replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /* ---------- Search dropdown (shared by customer and product pickers) ---------- */
    function picker({ input, menu, search, render, choose, query = () => input.value, isSelected = () => false }) {
        let results = [], active = 0;
        const open = () => { menu.hidden = false; input.setAttribute('aria-expanded', 'true'); };
        const close = () => { menu.hidden = true; input.setAttribute('aria-expanded', 'false'); };
        const draw = () => {
            results = search(norm(query()));
            active = Math.max(results.findIndex(isSelected), 0);
            menu.innerHTML = results.length
                ? results.map((r, i) => `<button type="button" class="picker-item${i === active ? ' active' : ''}${isSelected(r) ? ' selected' : ''}" data-i="${i}" role="option" aria-selected="${isSelected(r)}" ${r.disabled ? 'disabled' : ''}>${render(r)}${isSelected(r) ? '<i class="bi bi-check2 text-primary"></i>' : ''}</button>`).join('')
                : '<div class="picker-empty">مفيش نتايج</div>';
            open();
            menu.querySelector('.picker-item.active')?.scrollIntoView({ block: 'nearest' });
        };
        const highlight = () => menu.querySelectorAll('.picker-item').forEach((el, i) => {
            el.classList.toggle('active', i === active);
            if (i === active) el.scrollIntoView({ block: 'nearest' });
        });
        input.addEventListener('input', draw);
        input.addEventListener('click', draw);
        input.addEventListener('keydown', e => {
            if (menu.hidden && (e.key === 'ArrowDown' || e.key === 'Enter')) { e.preventDefault(); draw(); return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, results.length - 1); highlight(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); highlight(); }
            else if (e.key === 'Enter') { e.preventDefault(); if (results[active] && !results[active].disabled) { choose(results[active]); close(); } }
            else if (e.key === 'Escape') close();
        });
        menu.addEventListener('mousedown', e => e.preventDefault()); // keep focus in the input
        menu.addEventListener('click', e => {
            const b = e.target.closest('.picker-item');
            if (b && !b.disabled) { choose(results[+b.dataset.i]); close(); }
        });
        input.addEventListener('blur', () => setTimeout(close, 120));
        return { open: draw, close, isOpen: () => !menu.hidden };
    }

    /* ---------- 1. Customer: one field to search and pick ---------- */
    const customerInput = $('customer_id');
    const customerSearch = $('customerSearch');
    let selected = null;
    const label = c => c.name + (c.phone ? ' - ' + c.phone : '');

    function setCustomer(c, { focusNext = true } = {}) {
        selected = c;
        customerInput.value = c ? c.id : '';
        customerSearch.value = c ? label(c) : '';
        customerSearch.classList.toggle('has-value', !!c);
        customerSearch.classList.remove('is-invalid');
        $('customerClear').hidden = !c;
        $('customerError').hidden = true;
        const meta = $('customerMeta');
        // The phone is already in the field; show the address under it when there is one.
        meta.hidden = !(c && c.address);
        if (c && c.address) meta.innerHTML = `<i class="bi bi-geo-alt"></i> ${esc(c.address)}`;
        if (c && focusNext && !items.length) setTimeout(() => $('productSearch').focus(), 0);
    }

    const customerMenu = picker({
        input: customerSearch, menu: $('customerResults'),
        // While the field still shows the chosen customer, list everyone; once you type, filter.
        query: () => (selected && customerSearch.value === label(selected)) ? '' : customerSearch.value,
        isSelected: c => !!selected && c.id === selected.id,
        search: q => customers.filter(c => !q || norm(c.name).includes(q) || norm(c.phone).includes(q)),
        render: c => `<span class="avatar-sm">${esc(c.name.trim().charAt(0))}</span><span class="flex-grow-1"><span class="d-block fw-semibold">${esc(c.name)}</span><span class="d-block text-muted small" dir="ltr">${esc(c.phone || '')}</span></span>`,
        choose: c => setCustomer(c),
    });
    customerSearch.addEventListener('focus', () => customerSearch.select());
    // Leaving the field without picking: put the chosen customer back (or clear half-typed text).
    customerSearch.addEventListener('blur', () => setTimeout(() => {
        if (document.activeElement === customerSearch) return;
        if (selected) { if (customerSearch.value !== label(selected)) customerSearch.value = label(selected); }
        else customerSearch.value = '';
    }, 150));
    $('customerToggle').addEventListener('mousedown', e => e.preventDefault());
    $('customerToggle').addEventListener('click', () => {
        if (customerMenu.isOpen()) customerMenu.close();
        else { customerSearch.focus(); customerMenu.open(); }
    });
    $('customerClear').addEventListener('click', () => { setCustomer(null); customerSearch.focus(); customerMenu.open(); });

    /* ---------- Quick add customer ---------- */
    const ncModal = $('newCustomerModal'), ncForm = $('newCustomerForm');
    ncModal.addEventListener('show.bs.modal', () => {
        ncForm.reset();
        ncForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        $('ncError').hidden = true;
        // Start from what was typed in the search: digits go to the phone, anything else to the name.
        const typed = selected && customerSearch.value === label(selected) ? '' : customerSearch.value.trim();
        if (typed) (/^[\d\s+٠-٩-]+$/.test(typed) ? $('nc_phone') : $('nc_name')).value = typed;
    });
    ncModal.addEventListener('shown.bs.modal', () => ($('nc_name').value ? $('nc_phone') : $('nc_name')).focus());

    ncForm.addEventListener('submit', async e => {
        e.preventDefault();
        const save = $('ncSave'), html = save.innerHTML;
        ncForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        $('ncError').hidden = true;
        if (!ncForm.checkValidity()) {
            ncForm.querySelectorAll('input:invalid').forEach(el => {
                el.classList.add('is-invalid');
                el.parentElement.querySelector('.invalid-feedback').textContent = el.validity.valueMissing ? 'الخانة دي مطلوبة' : 'راجع الخانة دي';
            });
            ncForm.querySelector('input:invalid').focus();
            return;
        }
        save.disabled = true;
        save.innerHTML = '<span class="spinner-border spinner-border-sm"></span> جاري الحفظ...';
        try {
            const res = await fetch(ncForm.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(ncForm),
            });
            const data = await res.json().catch(() => ({}));
            if (res.status === 422) {
                Object.entries(data.errors || {}).forEach(([field, msgs]) => {
                    const input = ncForm.querySelector(`[name="${field}"]`);
                    if (!input) return;
                    input.classList.add('is-invalid');
                    input.parentElement.querySelector('.invalid-feedback').textContent = msgs[0];
                });
                ncForm.querySelector('.is-invalid')?.focus();
                return;
            }
            if (!res.ok || !data.customer) throw new Error('HTTP ' + res.status);
            customers.push(data.customer);
            customers.sort((a, b) => a.name.localeCompare(b.name, 'ar'));
            bootstrap.Modal.getInstance(ncModal).hide();
            setCustomer(data.customer);
            window.notify && notify('success', data.message);
        } catch (err) {
            $('ncError').textContent = res_msg(err);
            $('ncError').hidden = false;
        } finally {
            save.disabled = false;
            save.innerHTML = html;
        }
    });
    function res_msg(err) {
        return String(err).includes('419') ? 'الصفحة فضلت مفتوحة كتير. اعمل تحديث للصفحة وجرّب تاني.' : 'حصلت مشكلة وإحنا بنحفظ العميل، جرّب تاني.';
    }

    /* ---------- 2. Items ---------- */
    let items = []; // { product, price, qty }
    const list = $('itemsList');

    function addProduct(p, qty = 1, price = null) {
        const existing = items.find(i => i.product.id === p.id);
        if (existing) existing.qty += qty;
        else items.push({ product: p, price: price ?? p.price, qty });
        renderItems();
        const row = list.querySelector(`[data-id="${p.id}"] .qty-input`);
        if (row) row.closest('.item-row').classList.add('flash');
        $('productSearch').value = '';
    }

    function renderItems() {
        list.innerHTML = items.map((it, i) => {
            const p = it.product;
            const over = p.track && it.qty > p.stock;
            return `
            <div class="item-row${over ? ' has-error' : ''}" data-id="${p.id}">
                <input type="hidden" name="items[${i}][product_id]" value="${p.id}">
                <div class="item-info">
                    <div class="fw-semibold">${esc(p.name)}</div>
                    <div class="small ${over ? 'text-danger' : 'text-muted'}">
                        ${p.track ? (over ? `<i class="bi bi-exclamation-triangle"></i> المتاح ${p.stock} بس` : `متاح ${p.stock}`) : 'من غير مخزون'}
                        ${p.sku ? ` · كود ${esc(p.sku)}` : ''}
                    </div>
                </div>
                <div class="item-price">
                    <label class="small text-muted">السعر</label>
                    <input type="number" step="0.01" min="0.01" inputmode="decimal" class="form-control form-control-sm price-input" name="items[${i}][unit_price]" value="${it.price}" data-i="${i}">
                </div>
                <div class="item-qty">
                    <label class="small text-muted">الكمية</label>
                    <div class="mini-stepper">
                        <button type="button" class="btn btn-sm btn-light" data-step="-1" data-i="${i}" aria-label="إنقاص"><i class="bi bi-dash"></i></button>
                        <input type="number" min="1" inputmode="numeric" class="form-control form-control-sm qty-input" name="items[${i}][quantity]" value="${it.qty}" data-i="${i}">
                        <button type="button" class="btn btn-sm btn-light" data-step="1" data-i="${i}" aria-label="زيادة"><i class="bi bi-plus"></i></button>
                    </div>
                </div>
                <div class="item-total">
                    <label class="small text-muted">الإجمالي</label>
                    <div class="fw-bold line-total">${fmt(it.price * it.qty)}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger item-remove" data-remove="${i}" aria-label="شيل الصنف"><i class="bi bi-x-lg"></i></button>
            </div>`;
        }).join('');
        $('itemsEmpty').hidden = items.length > 0;
        updateTotals();
    }

    list.addEventListener('input', e => {
        const i = +e.target.dataset.i;
        if (e.target.classList.contains('price-input')) items[i].price = parseFloat(e.target.value) || 0;
        if (e.target.classList.contains('qty-input')) items[i].qty = Math.max(parseInt(e.target.value, 10) || 0, 0);
        const row = e.target.closest('.item-row');
        row.querySelector('.line-total').textContent = fmt(items[i].price * items[i].qty);
        const p = items[i].product, over = p.track && items[i].qty > p.stock;
        row.classList.toggle('has-error', over);
        updateTotals();
    });
    list.addEventListener('change', e => { if (e.target.classList.contains('qty-input')) renderItems(); });
    list.addEventListener('click', e => {
        const step = e.target.closest('[data-step]');
        if (step) { const it = items[+step.dataset.i]; it.qty = Math.max(it.qty + +step.dataset.step, 1); renderItems(); return; }
        const rm = e.target.closest('[data-remove]');
        if (rm) { items.splice(+rm.dataset.remove, 1); renderItems(); }
    });

    picker({
        input: $('productSearch'), menu: $('productResults'),
        search: q => products.filter(p => !q || norm(p.name).includes(q) || norm(p.sku).includes(q)).slice(0, 8)
            .map(p => Object.assign({}, p, { disabled: p.track && p.stock <= 0 })),
        render: p => `<span class="flex-grow-1"><span class="d-block fw-semibold">${esc(p.name)}</span><span class="d-block small ${p.track && p.stock <= 0 ? 'text-danger' : 'text-muted'}">${p.track ? (p.stock > 0 ? 'متاح ' + p.stock : 'نفد المخزون') : 'من غير مخزون'}${p.sku ? ' · ' + esc(p.sku) : ''}</span></span><span class="fw-semibold">${fmt(p.price)}</span>`,
        choose: p => addProduct(products.find(x => x.id === p.id)),
    });
    $('productChips')?.addEventListener('click', e => {
        const c = e.target.closest('.product-chip');
        if (c) addProduct(products.find(p => p.id === +c.dataset.id));
    });

    /* ---------- 3. Totals ---------- */
    const down = $('down_payment');
    const total = () => items.reduce((s, it) => s + it.price * it.qty, 0);
    function updateTotals() {
        const t = total(), d = parseFloat(down.value) || 0;
        $('sumCount').textContent = items.reduce((s, it) => s + it.qty, 0);
        $('sumTotal').textContent = fmt(t);
        $('sumRemaining').textContent = fmt(Math.max(t - d, 0));
        const badDown = t > 0 && d >= t;
        $('downError').hidden = !badDown;
        down.classList.toggle('is-invalid', badDown);
        const date = new Date($('invoice_date').value || Date.now());
        date.setMonth(date.getMonth() + 1);
        $('sumDue').textContent = t > 0 ? 'يتدفع على قسط واحد بتاريخ ' + date.toISOString().slice(0, 10) : '';
    }
    down.addEventListener('input', updateTotals);
    $('invoice_date').addEventListener('change', updateTotals);
    $('downChips').addEventListener('click', e => {
        const b = e.target.closest('[data-pct]');
        if (!b) return;
        const pct = +b.dataset.pct;
        down.value = pct ? (Math.floor(total() * pct / 100 * 100) / 100) : '';
        updateTotals();
    });

    /* ---------- Submit ---------- */
    const form = $('invoice-form');
    form.addEventListener('submit', e => {
        const problems = [];
        if (!customerInput.value) { $('customerError').hidden = false; customerSearch.classList.add('is-invalid'); problems.push(customerSearch); }
        const itemsErr = $('itemsError');
        itemsErr.hidden = true;
        if (!items.length) { itemsErr.hidden = false; itemsErr.querySelector('span').textContent = 'ضيف صنف واحد على الأقل'; problems.push($('productSearch')); }
        else if (items.some(it => it.product.track && it.qty > it.product.stock)) { itemsErr.hidden = false; itemsErr.querySelector('span').textContent = 'فيه صنف الكمية بتاعته أكبر من المتاح في المخزون'; problems.push(list.querySelector('.has-error .qty-input')); }
        else if (items.some(it => !(it.price > 0) || !(it.qty >= 1))) { itemsErr.hidden = false; itemsErr.querySelector('span').textContent = 'راجع السعر والكمية لكل صنف'; problems.push(list.querySelector('.price-input')); }
        if (!$('downError').hidden) problems.push(down);
        if (problems.length) {
            e.preventDefault();
            problems[0]?.focus();
            problems[0]?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
    document.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); form.requestSubmit($('saveBtn')); } });

    /* ---------- Start ---------- */
    const pre = customers.find(c => c.id === +customerInput.value);
    if (pre) setCustomer(pre, { focusNext: false });
    oldItems.forEach(o => { const p = products.find(x => x.id === o.product_id); if (p) items.push({ product: p, price: parseFloat(o.unit_price) || p.price, qty: o.quantity || 1 }); });
    renderItems();
    (pre ? $('productSearch') : $('customerSearch')).focus({ preventScroll: true });
})();
</script>
@endsection
