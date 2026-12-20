@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-file-earmark-plus"></i> إنشاء فاتورة جديدة</h4>
@endsection

@section('content')
    <form action="{{ route('workshop.invoices.store') }}" method="POST" id="invoice-form">
        @csrf

        {{-- بيانات أساسية --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0">بيانات الفاتورة</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="customer_id" class="form-label">العميل <span class="text-danger">*</span></label>
                        <select class="form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" required>
                            <option value="">-- اختر العميل --</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ (old('customer_id', $selectedCustomerId) == $customer->id) ? 'selected' : '' }}>
                                    {{ $customer->name }} - {{ $customer->phone }}
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="invoice_date" class="form-label">تاريخ الفاتورة <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('invoice_date') is-invalid @enderror" id="invoice_date" name="invoice_date" value="{{ old('invoice_date', date('Y-m-d')) }}" required>
                        @error('invoice_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="notes" class="form-label">ملاحظات</label>
                        <input type="text" class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" value="{{ old('notes') }}">
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- أصناف الفاتورة --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0">أصناف الفاتورة</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="items-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 30%">المنتج</th>
                                <th style="width: 15%">سعر الوحدة</th>
                                <th style="width: 10%">الكمية</th>
                                <th style="width: 10%">المتاح</th>
                                <th style="width: 15%">الإجمالي</th>
                                <th style="width: 10%"></th>
                            </tr>
                        </thead>
                        <tbody id="items-body">
                            {{-- الصفوف هتتضاف بالـ JS --}}
                        </tbody>
                        <tfoot class="table-light">
                            <tr class="fw-bold">
                                <td colspan="4" class="text-start">المجموع</td>
                                <td id="subtotal-display">0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="alert alert-danger mx-3 mb-2 d-none" id="items-error">
                    <i class="bi bi-exclamation-triangle-fill"></i> لازم تضيف صنف واحد على الأقل
                </div>
                @error('items')
                    <div class="text-danger small px-3 pb-2">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- تفاصيل الدفع --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0">تفاصيل الدفع</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="down_payment" class="form-label">المقدم (اختياري)</label>
                        <input type="number" step="0.01" min="0" class="form-control @error('down_payment') is-invalid @enderror" id="down_payment" name="down_payment" value="{{ old('down_payment', 0) }}" oninput="calculateTotals()">
                        @error('down_payment')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">المبلغ المتبقي</label>
                        <div class="form-control bg-light fw-bold text-danger" id="remaining-display">0.00</div>
                    </div>
                </div>

                <input type="hidden" name="payment_method" value="installments">
                <input type="hidden" name="num_months" value="1">
                <input type="hidden" name="redirect_back" value="{{ url()->previous() }}">
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle"></i> حفظ الفاتورة
            </button>
            <a href="{{ url()->previous() }}" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> إلغاء
            </a>
        </div>
    </form>
@endsection

@section('scripts')
<script>
    const products = @json($products);
    let itemIndex = 0;

    function addItem(productId = '', unitPrice = '', quantity = 1) {
        const tbody = document.getElementById('items-body');
        const tr = document.createElement('tr');
        tr.id = 'item-row-' + itemIndex;

        let productOptions = '<option value="">-- اختر المنتج --</option>';
        products.forEach(p => {
            const selected = (productId == p.id) ? 'selected' : '';
            const stockInfo = p.track_stock ? ` (متاح: ${p.stock_quantity})` : '';
            productOptions += `<option value="${p.id}" data-price="${p.price}" data-stock="${p.stock_quantity}" data-track-stock="${p.track_stock ? 1 : 0}" ${selected}>${p.name}${stockInfo}</option>`;
        });

        tr.innerHTML = `
            <td>
                <select class="form-select form-select-sm" name="items[${itemIndex}][product_id]" onchange="onProductChange(this, ${itemIndex})">
                    ${productOptions}
                </select>
            </td>
            <td>
                <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="items[${itemIndex}][unit_price]" id="price-${itemIndex}" value="${unitPrice}" oninput="calculateLineTotal(${itemIndex})">
            </td>
            <td>
                <input type="number" min="1" class="form-control form-control-sm" name="items[${itemIndex}][quantity]" id="qty-${itemIndex}" value="${quantity}" oninput="calculateLineTotal(${itemIndex})">
            </td>
            <td>
                <span id="stock-${itemIndex}" class="text-muted">-</span>
            </td>
            <td>
                <span id="line-total-${itemIndex}" class="fw-bold">0.00</span>
            </td>
            <td>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeItem(${itemIndex})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        calculateLineTotal(itemIndex);
        itemIndex++;
    }

    function removeItem(idx) {
        const row = document.getElementById('item-row-' + idx);
        if (row) {
            row.remove();
            calculateTotals();
        }
    }

    function onProductChange(select, idx) {
        const option = select.options[select.selectedIndex];
        const productId = option.value;

        // منع تكرار نفس المنتج
        if (productId) {
            const allSelects = document.getElementById('items-body').querySelectorAll('select');
            for (const s of allSelects) {
                if (s !== select && s.value === productId) {
                    select.value = '';
                    document.getElementById('price-' + idx).value = '';
                    calculateLineTotal(idx);
                    // ركز على الكمية في الصف اللي فيه المنتج ده
                    const existingRow = s.closest('tr');
                    const qtyInput = existingRow.querySelector('input[id^="qty-"]');
                    if (qtyInput) {
                        qtyInput.focus();
                        qtyInput.select();
                    }
                    return;
                }
            }
        }

        const price = option.dataset.price || '';
        document.getElementById('price-' + idx).value = price;

        // عرض المخزون المتاح
        const stockEl = document.getElementById('stock-' + idx);
        if (productId && option.dataset.trackStock === '1') {
            const stock = parseInt(option.dataset.stock) || 0;
            stockEl.innerHTML = stock > 0
                ? `<span class="badge bg-success">${stock}</span>`
                : `<span class="badge bg-danger">نفد</span>`;
        } else {
            stockEl.innerHTML = '<span class="text-muted">-</span>';
        }

        calculateLineTotal(idx);

        // لو اختار منتج وهو آخر صف، يضيف صف جديد تلقائي
        if (productId) {
            const rows = document.getElementById('items-body').querySelectorAll('tr');
            const lastRow = rows[rows.length - 1];
            if (lastRow && lastRow.id === 'item-row-' + idx) {
                addItem();
            }
        }
    }

    function calculateLineTotal(idx) {
        const price = parseFloat(document.getElementById('price-' + idx)?.value) || 0;
        const qty = parseInt(document.getElementById('qty-' + idx)?.value) || 0;
        const lineTotal = price * qty;
        const el = document.getElementById('line-total-' + idx);
        if (el) el.textContent = lineTotal.toFixed(2);
        calculateTotals();
    }

    function calculateTotals() {
        let subtotal = 0;
        document.querySelectorAll('[id^="line-total-"]').forEach(el => {
            subtotal += parseFloat(el.textContent) || 0;
        });

        document.getElementById('subtotal-display').textContent = subtotal.toFixed(2);

        const downPayment = parseFloat(document.getElementById('down_payment').value) || 0;
        const remaining = subtotal - downPayment;
        document.getElementById('remaining-display').textContent = remaining.toFixed(2);
    }

    // قبل الإرسال: شيل الصفوف الفاضية
    document.getElementById('invoice-form').addEventListener('submit', function(e) {
        const rows = document.getElementById('items-body').querySelectorAll('tr');
        rows.forEach(row => {
            const select = row.querySelector('select');
            if (select && !select.value) {
                row.remove();
            }
        });

        const errorEl = document.getElementById('items-error');

        // لو مفيش أصناف خالص، امنع الإرسال وأظهر رسالة
        if (document.getElementById('items-body').querySelectorAll('tr').length === 0) {
            e.preventDefault();
            errorEl.classList.remove('d-none');
            addItem();
            setTimeout(() => errorEl.classList.add('d-none'), 3000);
        } else {
            errorEl.classList.add('d-none');
        }
    });

    // تهيئة الصفحة
    document.addEventListener('DOMContentLoaded', function() {
        // لو في بيانات قديمة (old input)
        @if(old('items'))
            @foreach(old('items') as $i => $item)
                addItem('{{ $item['product_id'] ?? '' }}', '{{ $item['unit_price'] ?? '' }}', '{{ $item['quantity'] ?? 1 }}');
            @endforeach
        @else
            addItem();
        @endif

        calculateTotals();
    });
</script>
@endsection
