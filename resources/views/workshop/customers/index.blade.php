@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-people"></i> إدارة العملاء</h4>
@endsection

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0">قائمة العملاء</h6>
            <div class="d-flex gap-2 align-items-center">
                <form action="{{ route('workshop.customers.index') }}" method="GET" class="d-flex gap-2">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" class="form-control" name="search" placeholder="ابحث باسم العميل..." value="{{ request('search') }}">
                        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                        @if(request('search'))
                            <a href="{{ route('workshop.customers.index') }}" class="btn btn-outline-danger"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </form>
                <a href="{{ route('workshop.customers.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle"></i> إضافة عميل
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>الهاتف</th>
                            <th>البريد الإلكتروني</th>
                            <th>عدد الأقساط</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $customer)
                            <tr>
                                <td>{{ $customer->id }}</td>
                                <td>
                                    <a href="{{ route('workshop.customers.show', $customer) }}" class="text-decoration-none fw-semibold">
                                        {{ $customer->name }}
                                    </a>
                                </td>
                                <td>{{ $customer->phone }}</td>
                                <td>{{ $customer->email ?? '-' }}</td>
                                <td><span class="badge bg-secondary">{{ $customer->installments_count }}</span></td>
                                <td>
                                    <a href="{{ route('workshop.customers.show', $customer) }}" class="btn btn-sm btn-outline-info" title="عرض">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('workshop.customers.edit', $customer) }}" class="btn btn-sm btn-outline-warning" title="تعديل">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('workshop.customers.destroy', $customer) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا العميل؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">لا يوجد عملاء بعد</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($customers->hasPages())
            <div class="card-footer bg-white">
                {{ $customers->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
@endsection
