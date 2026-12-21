@extends('layouts.workshop')

@php
    $totals = [
        'customers' => $branches->sum('customers_count'),
        'products' => $branches->sum('products_count'),
        'invoices' => $branches->sum('invoices_count'),
        'sales' => $branches->sum('invoices_sum_subtotal'),
    ];
    // Reopen the right modal after a failed submit.
    $reopen = $errors->any() ? (old('_branch_id') ? 'edit' : 'create') : null;
@endphp

@section('page-title')
    <div class="page-heading">
        <h4 class="mb-0">الفروع</h4>
        <div class="text-muted small mt-1">كل فروع الورشة في مكان واحد: بدّل بينهم، عدّل بياناتهم، وتابع شغل كل فرع</div>
    </div>
@endsection

@section('page-actions')
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createBranchModal">
        <i class="bi bi-plus-lg"></i> فرع جديد
    </button>
@endsection

@section('content')
    {{-- Totals across all branches --}}
    <div class="row g-3 mb-4">
        @foreach([
            ['الفروع', $branches->count(), 'bi-building', 'primary'],
            ['العملاء', number_format($totals['customers']), 'bi-people', 'info'],
            ['الفواتير', number_format($totals['invoices']), 'bi-receipt', 'warning'],
            ['إجمالي المبيعات', money($totals['sales']), 'bi-graph-up-arrow', 'success'],
        ] as [$label, $value, $icon, $tone])
            <div class="col-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="stat-icon bg-{{ $tone }} bg-opacity-10 text-{{ $tone }}"><i class="bi {{ $icon }}"></i></div>
                        <div>
                            <div class="text-muted small">{{ $label }}</div>
                            <div class="fs-4 fw-bold">{{ $value }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Branch cards --}}
    <div class="row g-3">
        @foreach($branches as $branch)
            @php
                $isCurrent = $branch->id == $activeBranchId;
                $hasData = $branch->customers_count || $branch->products_count || $branch->invoices_count;
                $share = $totals['sales'] > 0 ? round($branch->invoices_sum_subtotal / $totals['sales'] * 100) : 0;
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card branch-card h-100 {{ $isCurrent ? 'is-current' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start gap-3">
                            <div class="branch-icon"><i class="bi bi-shop-window"></i></div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h6 class="mb-0 fw-bold text-truncate">{{ $branch->name }}</h6>
                                    @if($isCurrent)
                                        <span class="badge bg-primary"><i class="bi bi-geo-alt-fill"></i> الفرع الحالي</span>
                                    @elseif(!$branch->is_active)
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">موقوف</span>
                                    @endif
                                </div>
                                <div class="branch-contact mt-1">
                                    <div><i class="bi bi-geo-alt"></i> {{ $branch->address ?: 'مفيش عنوان' }}</div>
                                    <div><i class="bi bi-telephone"></i> <span dir="ltr">{{ $branch->phone ?: '-' }}</span></div>
                                </div>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border-0" data-bs-toggle="dropdown" aria-label="خيارات الفرع"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editBranchModal"
                                                data-id="{{ $branch->id }}" data-url="{{ route('workshop.branches.update', $branch) }}"
                                                data-name="{{ $branch->name }}" data-phone="{{ $branch->phone }}" data-address="{{ $branch->address }}">
                                            <i class="bi bi-pencil"></i> تعديل البيانات
                                        </button>
                                    </li>
                                    @if($branches->count() > 1)
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            @if($hasData)
                                                <span class="dropdown-item text-muted disabled-hint" title="الفرع فيه عملاء أو منتجات أو فواتير">
                                                    <i class="bi bi-lock"></i> مينفعش يتمسح (فيه بيانات)
                                                </span>
                                            @else
                                                <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteBranchModal"
                                                        data-url="{{ route('workshop.branches.destroy', $branch) }}" data-name="{{ $branch->name }}">
                                                    <i class="bi bi-trash"></i> حذف الفرع
                                                </button>
                                            @endif
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>

                        <div class="branch-stats my-3">
                            <div><div class="value">{{ number_format($branch->customers_count) }}</div><div class="label">عميل</div></div>
                            <div><div class="value">{{ number_format($branch->products_count) }}</div><div class="label">منتج</div></div>
                            <div><div class="value">{{ number_format($branch->invoices_count) }}</div><div class="label">فاتورة</div></div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">المبيعات</span>
                                <span class="fw-semibold">{{ money($branch->invoices_sum_subtotal ?? 0) }}</span>
                            </div>
                            <div class="meter meter-thin"><div class="meter-fill" style="width: {{ $share }}%"></div></div>
                            <div class="text-muted small mt-1">{{ $share }}% من مبيعات الورشة</div>
                        </div>

                        <div class="mt-auto">
                            @if($isCurrent)
                                <a href="{{ route('workshop.dashboard') }}" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-speedometer2"></i> افتح لوحة الفرع</a>
                            @else
                                <form action="{{ route('workshop.branches.switch') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-arrow-left-right"></i> اشتغل على الفرع ده</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Add-branch tile --}}
        <div class="col-md-6 col-xl-4">
            <button type="button" class="branch-add h-100 w-100" data-bs-toggle="modal" data-bs-target="#createBranchModal">
                <span class="branch-add-icon"><i class="bi bi-plus-lg"></i></span>
                <span class="fw-semibold">إضافة فرع جديد</span>
                <span class="text-muted small">كل فرع ليه عملاءه ومنتجاته وفواتيره</span>
            </button>
        </div>
    </div>

    {{-- Create modal --}}
    <div class="modal fade" id="createBranchModal" tabindex="-1" aria-labelledby="createBranchTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('workshop.branches.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="createBranchTitle">فرع جديد</h5>
                            <div class="text-muted small">تقدر تبدّل له بعد ما تضيفه</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @include('workshop.branches._fields', ['prefix' => 'create', 'values' => $reopen === 'create' ? old() : []])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> إضافة الفرع</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit modal (shared by all branches) --}}
    <div class="modal fade" id="editBranchModal" tabindex="-1" aria-labelledby="editBranchTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="editBranchForm" action="{{ $reopen === 'edit' ? route('workshop.branches.update', old('_branch_id')) : '' }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_branch_id" id="editBranchId" value="{{ old('_branch_id') }}">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="editBranchTitle">تعديل الفرع</h5>
                            <div class="text-muted small" id="editBranchSubtitle"></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @include('workshop.branches._fields', ['prefix' => 'edit', 'values' => $reopen === 'edit' ? old() : []])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete confirmation --}}
    <div class="modal fade" id="deleteBranchModal" tabindex="-1" aria-labelledby="deleteBranchTitle">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form method="POST" id="deleteBranchForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-body text-center p-4">
                        <div class="delete-icon mb-3"><i class="bi bi-trash3"></i></div>
                        <h6 class="fw-bold" id="deleteBranchTitle">حذف الفرع؟</h6>
                        <p class="text-muted small mb-0">هيتمسح فرع <strong id="deleteBranchName"></strong> نهائياً. الخطوة دي مينفعش ترجع فيها.</p>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger">أيوه، امسح</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const editModal = document.getElementById('editBranchModal');
            editModal.addEventListener('show.bs.modal', e => {
                const b = e.relatedTarget;
                if (!b) return; // reopened after a validation error: keep the old input
                document.getElementById('editBranchForm').action = b.dataset.url;
                document.getElementById('editBranchId').value = b.dataset.id;
                document.getElementById('editBranchSubtitle').textContent = b.dataset.name;
                document.getElementById('edit_name').value = b.dataset.name || '';
                document.getElementById('edit_phone').value = b.dataset.phone || '';
                document.getElementById('edit_address').value = b.dataset.address || '';
                editModal.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            });
            editModal.addEventListener('shown.bs.modal', () => document.getElementById('edit_name').focus());
            document.getElementById('createBranchModal').addEventListener('shown.bs.modal', () => document.getElementById('create_name').focus());

            document.getElementById('deleteBranchModal').addEventListener('show.bs.modal', e => {
                document.getElementById('deleteBranchForm').action = e.relatedTarget.dataset.url;
                document.getElementById('deleteBranchName').textContent = e.relatedTarget.dataset.name;
            });
            document.getElementById('deleteBranchForm').addEventListener('submit', e => e.target.querySelector('[type=submit]').disabled = true);

            @if($reopen)
                new bootstrap.Modal(document.getElementById('{{ $reopen }}BranchModal')).show();
            @endif
        })();
    </script>
@endsection
