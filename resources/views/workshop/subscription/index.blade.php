@extends('layouts.workshop')

@php
    $active = $user->hasActiveSubscription();
    $ringColor = !$active ? '#dc2626' : match ($currentReminder['stage'] ?? null) {
        1 => '#dc2626', 5 => '#f59e0b', 10 => '#257de0', default => '#16a34a',
    };
    $statusMeta = [
        'paid' => ['مدفوع', 'success'],
        'pending' => ['قيد المراجعة', 'warning'],
        'failed' => ['فشل', 'danger'],
    ];
@endphp

@section('page-title')
    <div class="page-heading">
        <h4 class="mb-0">اشتراكي</h4>
        <div class="text-muted small mt-1">حالة اشتراكك والتنبيهات وسجل المدفوعات</div>
    </div>
@endsection

@section('page-actions')
    <a href="{{ route('workshop.subscription.renew') }}" class="btn btn-primary btn-sm"><i class="bi bi-arrow-repeat"></i> تجديد الاشتراك</a>
@endsection

@section('content')
    @if($currentReminder)
        <div class="alert alert-{{ $currentReminder['tone'] }} d-flex align-items-center gap-3">
            <i class="bi bi-alarm-fill fs-4"></i>
            <div class="flex-grow-1">
                <div class="fw-bold">{{ $currentReminder['title'] }}</div>
                <div>{{ $currentReminder['message'] }}</div>
            </div>
            <a href="{{ route('workshop.subscription.renew') }}" class="btn btn-sm btn-{{ $currentReminder['tone'] === 'info' ? 'primary' : $currentReminder['tone'] }}">جدد دلوقتي</a>
        </div>
    @elseif(!$active)
        <div class="alert alert-danger d-flex align-items-center gap-3">
            <i class="bi bi-x-octagon-fill fs-4"></i>
            <div class="flex-grow-1"><div class="fw-bold">اشتراكك منتهي</div><div>جدد الاشتراك عشان تقدر تكمل شغلك.</div></div>
            <a href="{{ route('workshop.subscription.renew') }}" class="btn btn-sm btn-danger">جدد دلوقتي</a>
        </div>
    @endif

    @if($pendingRequest)
        <div class="alert alert-info d-flex align-items-center gap-3">
            <i class="bi bi-hourglass-split fs-4"></i>
            <div>
                <div class="fw-bold">طلب تجديد قيد المراجعة</div>
                <div>بعد ما الإدارة تأكد الدفع ({{ money($pendingRequest->amount) }})، اشتراكك هيبقى ساري لحد <strong>{{ $pendingRequest->end_date->format('Y-m-d') }}</strong>.</div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-3">
        {{-- Status ring --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-shield-check"></i> حالة الاشتراك</h6>
                    @if($active)
                        <span class="badge bg-success-subtle text-success-emphasis">فعّال</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger-emphasis">منتهي</span>
                    @endif
                </div>
                <div class="card-body">
                    <div class="donut-summary">
                        <div class="donut-wrap">
                            <canvas id="periodDonut" role="img" aria-label="متبقي {{ max($daysLeft ?? 0, 0) }} يوم من الاشتراك"></canvas>
                            <div class="donut-center">
                                <div class="donut-value" style="color: {{ $ringColor }}">{{ max($daysLeft ?? 0, 0) }}</div>
                                <div class="donut-label">يوم متبقي</div>
                            </div>
                        </div>
                        <div class="donut-legend">
                            <div class="legend-row"><span class="legend-key"><span class="dot" style="background: {{ $ringColor }}"></span> متبقي</span><span class="legend-val">{{ $period['left'] ?? 0 }} يوم</span></div>
                            <div class="legend-row"><span class="legend-key"><span class="dot" style="background:#cbd5e1"></span> مستخدم</span><span class="legend-val">{{ $period['used'] ?? 0 }} يوم</span></div>
                            <div class="legend-row legend-total">
                                <span class="legend-key">{{ $active ? 'ينتهي في' : 'انتهى في' }}</span>
                                <span class="legend-val">{{ $user->subscription_ends_at?->format('Y-m-d') ?? 'غير محدد' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Reminder timeline --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-bell"></i> تنبيهات التجديد</h6>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">هيوصلك تنبيه في الموقع (رسالة منبثقة + الجرس اللي فوق) قبل ما الاشتراك يخلص بـ 10 أيام و5 أيام ويوم واحد.</p>
                    <div class="reminder-track">
                        @foreach($reminders as $r)
                            @php
                                $isCurrent = $currentReminder && $currentReminder['stage'] === $r['days'];
                                $state = $isCurrent ? 'current' : ($r['reached'] ? 'done' : 'upcoming');
                                $tone = $r['days'] === 10 ? 'primary' : ($r['days'] === 5 ? 'warning' : 'danger');
                            @endphp
                            <div class="reminder-step is-{{ $state }}">
                                <div class="reminder-dot text-{{ $tone }} bg-{{ $tone }} bg-opacity-10">
                                    <i class="bi {{ $state === 'done' ? 'bi-check-lg' : 'bi-alarm' }}"></i>
                                </div>
                                <div class="fw-semibold mt-2">{{ $r['days'] === 1 ? 'قبلها بيوم' : 'قبلها بـ ' . $r['days'] . ' أيام' }}</div>
                                <div class="text-muted small">{{ $r['date']?->format('Y-m-d') ?? '-' }}</div>
                                <span class="badge mt-1 {{ $state === 'current' ? 'bg-' . $tone : ($state === 'done' ? 'bg-light text-muted border' : 'bg-light text-dark border') }}">
                                    {{ $state === 'current' ? 'دلوقتي' : ($state === 'done' ? 'عدّى' : 'جاي') }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="row g-2 mt-3">
                        <div class="col-6"><div class="summary-tile"><div class="label">إجمالي المدفوع</div><div class="value">{{ money($totals['paid']) }}</div></div></div>
                        <div class="col-6"><div class="summary-tile"><div class="label">طلبات الاشتراك</div><div class="value">{{ $totals['count'] }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- History --}}
    <div class="card">
        <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-clock-history"></i> سجل الاشتراكات</h6></div>
        <div class="card-body p-0">
            @if($subscriptions->isEmpty())
                <div class="empty-state"><i class="bi bi-receipt"></i><div>لسه مفيش اشتراكات</div></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>الخطة</th>
                                <th>المبلغ</th>
                                <th>الفترة</th>
                                <th>طريقة الدفع</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($subscriptions as $subscription)
                                @php [$label, $tone] = $statusMeta[$subscription->status] ?? [$subscription->status, 'secondary']; @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ \Illuminate\Support\Str::after($subscription->notes ?? '', 'خطة: ') ?: 'اشتراك' }}</div>
                                        <div class="text-muted small">طلب في {{ $subscription->created_at->format('Y-m-d') }}</div>
                                    </td>
                                    <td class="fw-semibold">{{ money($subscription->amount) }}</td>
                                    <td>
                                        <span dir="ltr">{{ $subscription->start_date->format('Y-m-d') }}</span>
                                        <i class="bi bi-arrow-left text-muted mx-1"></i>
                                        <span dir="ltr">{{ $subscription->end_date->format('Y-m-d') }}</span>
                                    </td>
                                    <td>{{ $subscription->payment_method === 'manual' ? 'يدوي' : 'إلكتروني' }}</td>
                                    <td><span class="badge bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis">{{ $label }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if($subscriptions->hasPages())
            <div class="card-footer bg-white">{{ $subscriptions->links() }}</div>
        @endif
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/charts.js') }}?v=6"></script>
    <script>
        renderDonutChart('periodDonut', {
            money: false,
            slices: [
                { label: 'يوم متبقي', value: {{ $period['left'] ?? 0 }}, color: '{{ $ringColor }}' },
                { label: 'يوم مستخدم', value: {{ $period['used'] ?? 0 }}, color: '#cbd5e1' },
            ],
        });
    </script>
@endsection
