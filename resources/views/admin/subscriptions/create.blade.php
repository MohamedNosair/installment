@extends('layouts.admin')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-plus-circle"></i> تسجيل اشتراك يدوي</h4>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form action="{{ route('admin.subscriptions.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="user_id" class="form-label">الورشة <span class="text-danger">*</span></label>
                            <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id" required>
                                <option value="">اختر الورشة...</option>
                                @foreach($workshops as $workshop)
                                    <option value="{{ $workshop->id }}" {{ old('user_id') == $workshop->id ? 'selected' : '' }}>
                                        {{ $workshop->shop_name }} - {{ $workshop->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="plan_id" class="form-label">خطة الاشتراك <span class="text-danger">*</span></label>
                            <select class="form-select @error('plan_id') is-invalid @enderror" id="plan_id" name="plan_id" required>
                                <option value="">اختر الخطة...</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" {{ old('plan_id') == $plan->id ? 'selected' : '' }}>
                                        {{ $plan->name }} - {{ number_format($plan->price, 2) }} ({{ $plan->duration_days }} يوم)
                                    </option>
                                @endforeach
                            </select>
                            @error('plan_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="payment_method" class="form-label">طريقة الدفع <span class="text-danger">*</span></label>
                            <select class="form-select @error('payment_method') is-invalid @enderror" id="payment_method" name="payment_method" required>
                                <option value="manual" {{ old('payment_method') === 'manual' ? 'selected' : '' }}>يدوي (كاش)</option>
                                <option value="electronic" {{ old('payment_method') === 'electronic' ? 'selected' : '' }}>إلكتروني</option>
                            </select>
                            @error('payment_method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="transaction_id" class="form-label">رقم العملية (اختياري)</label>
                            <input type="text" class="form-control @error('transaction_id') is-invalid @enderror" id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}">
                            @error('transaction_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="notes" class="form-label">ملاحظات</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> تسجيل الاشتراك</button>
                            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-right"></i> رجوع</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
