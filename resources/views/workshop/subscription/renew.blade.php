@extends('layouts.workshop')

@section('page-title')
    <h4 class="mb-0"><i class="bi bi-arrow-repeat"></i> تجديد الاشتراك</h4>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            @if($plans->count() > 0)
                <div class="row g-3">
                    @foreach($plans as $plan)
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <h5 class="card-title">{{ $plan->name }}</h5>
                                    <div class="my-3">
                                        <span class="fs-2 fw-bold text-primary">{{ number_format($plan->price, 2) }}</span>
                                        <span class="text-muted">/ {{ $plan->duration_days }} يوم</span>
                                    </div>
                                    @if($plan->description)
                                        <p class="text-muted small">{{ $plan->description }}</p>
                                    @endif
                                    <form action="{{ route('workshop.subscription.pay') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                        <button type="submit" class="btn btn-primary w-100" onclick="return confirm('هل تريد طلب هذه الخطة؟')">
                                            <i class="bi bi-credit-card"></i> اشترك الآن
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-info-circle fs-1 text-muted"></i>
                        <p class="mt-3 text-muted">لا توجد خطط اشتراك متاحة حالياً. تواصل مع الإدارة.</p>
                    </div>
                </div>
            @endif

            <div class="text-center mt-3">
                <a href="{{ route('workshop.subscription.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-right"></i> رجوع</a>
            </div>
        </div>
    </div>
@endsection
