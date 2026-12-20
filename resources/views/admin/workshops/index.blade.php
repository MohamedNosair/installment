@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-shop"></i> إدارة الورش</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">قائمة الورش</h6>
            <a href="{{ route('admin.workshops.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة ورشة
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>اسم الورشة</th>
                            <th>المالك</th>
                            <th>البريد</th>
                            <th>الهاتف</th>
                            <th>الحالة</th>
                            <th>الاشتراك</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($workshops as $workshop)
                            <tr>
                                <td>{{ $workshop->id }}</td>
                                <td>
                                    <a href="{{ route('admin.workshops.show', $workshop) }}" class="text-decoration-none fw-semibold">
                                        {{ $workshop->shop_name }}
                                    </a>
                                </td>
                                <td>{{ $workshop->name }}</td>
                                <td>{{ $workshop->email }}</td>
                                <td>{{ $workshop->phone }}</td>
                                <td>
                                    @if($workshop->is_active)
                                        <span class="badge bg-success">نشط</span>
                                    @else
                                        <span class="badge bg-danger">معلق</span>
                                    @endif
                                </td>
                                <td>
                                    @if($workshop->hasActiveSubscription())
                                        <span class="badge bg-success">{{ $workshop->subscription_ends_at->format('Y-m-d') }}</span>
                                    @else
                                        <span class="badge bg-danger">منتهي</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.workshops.show', $workshop) }}" class="btn btn-sm btn-outline-info" title="عرض"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('admin.workshops.edit', $workshop) }}" class="btn btn-sm btn-outline-warning" title="تعديل"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.workshops.toggle-status', $workshop) }}" method="POST" class="d-inline">
                                        @csrf
                                        @if($workshop->is_active)
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="تعليق" onclick="return confirm('هل تريد تعليق هذه الورشة؟')">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="تفعيل" onclick="return confirm('هل تريد تفعيل هذه الورشة؟')">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">لا توجد ورش مسجلة بعد</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($workshops->hasPages())
            <div class="card-footer bg-white">{{ $workshops->links() }}</div>
        @endif
    </div>
@endsection
