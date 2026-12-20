@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-building"></i> إدارة الفروع</h4>
@endsection

@section('content')
    <div class="row g-3">
        {{-- إضافة فرع جديد --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-plus-circle"></i> إضافة فرع جديد</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('workshop.branches.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">اسم الفرع <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">الهاتف</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">العنوان</label>
                            <input type="text" class="form-control @error('address') is-invalid @enderror" id="address" name="address" value="{{ old('address') }}">
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> إضافة
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- قائمة الفروع --}}
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">الفروع ({{ $branches->count() }})</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>الفرع</th>
                                    <th>الهاتف</th>
                                    <th>العملاء</th>
                                    <th>المنتجات</th>
                                    <th>الفواتير</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($branches as $branch)
                                    <tr>
                                        <td>
                                            <strong>{{ $branch->name }}</strong>
                                            @if($branch->id == $activeBranchId)
                                                <span class="badge bg-primary ms-1">نشط</span>
                                            @endif
                                            @if($branch->address)
                                                <br><small class="text-muted">{{ $branch->address }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $branch->phone ?? '-' }}</td>
                                        <td>{{ $branch->customers_count }}</td>
                                        <td>{{ $branch->products_count }}</td>
                                        <td>{{ $branch->invoices_count }}</td>
                                        <td>
                                            @if($branch->id == $activeBranchId)
                                                <span class="badge bg-success">الفرع الحالي</span>
                                            @else
                                                <form action="{{ route('workshop.branches.switch') }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm">
                                                        <i class="bi bi-arrow-repeat"></i> تبديل
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editBranch{{ $branch->id }}">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            @if($branches->count() > 1)
                                                <form action="{{ route('workshop.branches.destroy', $branch) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا الفرع؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>

                                    {{-- Modal تعديل الفرع --}}
                                    <div class="modal fade" id="editBranch{{ $branch->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="{{ route('workshop.branches.update', $branch) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">تعديل فرع: {{ $branch->name }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label">اسم الفرع <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="name" value="{{ $branch->name }}" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">الهاتف</label>
                                                            <input type="text" class="form-control" name="phone" value="{{ $branch->phone }}">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">العنوان</label>
                                                            <input type="text" class="form-control" name="address" value="{{ $branch->address }}">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                        <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
