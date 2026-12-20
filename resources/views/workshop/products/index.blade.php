@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-box-seam"></i> إدارة المنتجات</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">قائمة المنتجات</h6>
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
                                <td>{{ number_format($product->price, 2) }}</td>
                                <td>{{ $product->sku ?? '-' }}</td>
                                <td>
                                    @if($product->track_stock)
                                        @if($product->stock_quantity > 0)
                                            <span class="badge bg-success">{{ $product->stock_quantity }}</span>
                                        @else
                                            <span class="badge bg-danger">نفد</span>
                                        @endif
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
                                <td colspan="7" class="text-center text-muted py-4">لا توجد منتجات بعد</td>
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
@endsection
