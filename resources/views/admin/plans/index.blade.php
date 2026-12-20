@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-list-check"></i> خطط الاشتراك</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">قائمة الخطط</h6>
            <a href="{{ route('admin.plans.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة خطة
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
                            <th>المدة (أيام)</th>
                            <th>الوصف</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $plan)
                            <tr>
                                <td>{{ $plan->id }}</td>
                                <td class="fw-semibold">{{ $plan->name }}</td>
                                <td>{{ number_format($plan->price, 2) }}</td>
                                <td>{{ $plan->duration_days }}</td>
                                <td>{{ Str::limit($plan->description, 50) ?? '-' }}</td>
                                <td>
                                    @if($plan->is_active)
                                        <span class="badge bg-success">نشط</span>
                                    @else
                                        <span class="badge bg-secondary">غير نشط</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-warning" title="تعديل"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذه الخطة؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">لا توجد خطط بعد</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($plans->hasPages())
            <div class="card-footer bg-white">{{ $plans->links() }}</div>
        @endif
    </div>
@endsection
