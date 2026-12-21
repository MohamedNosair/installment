{{-- Toast notifications for flash messages and validation errors. Included by every dashboard layout. --}}
@php
    $toasts = [];
    foreach ([
        'success' => ['success', 'تمت العملية بنجاح', 'bi-check-circle-fill'],
        'status'  => ['success', 'تم', 'bi-check-circle-fill'],
        'warning' => ['warning', 'تنبيه', 'bi-exclamation-triangle-fill'],
        'error'   => ['danger', 'حدث خطأ', 'bi-x-circle-fill'],
        'info'    => ['info', 'معلومة', 'bi-info-circle-fill'],
    ] as $key => [$tone, $title, $icon]) {
        if (session()->has($key) && is_string(session($key))) {
            $toasts[] = compact('tone', 'title', 'icon') + ['body' => session($key), 'sticky' => $tone !== 'success'];
        }
    }
@endphp

<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false">
    @foreach($toasts as $t)
        <div class="app-toast app-toast-{{ $t['tone'] }}" role="{{ $t['tone'] === 'danger' ? 'alert' : 'status' }}" data-autohide="{{ $t['sticky'] ? 'false' : 'true' }}">
            <div class="app-toast-icon"><i class="bi {{ $t['icon'] }}"></i></div>
            <div class="app-toast-content">
                <div class="app-toast-title">{{ $t['title'] }}</div>
                <div class="app-toast-body">{{ $t['body'] }}</div>
            </div>
            <button type="button" class="app-toast-close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>
            <div class="app-toast-progress"></div>
        </div>
    @endforeach

    @php
        // Subscription reminder (10 / 5 / 1 day before expiry): pop up once per stage, then it lives in the header bell.
        $subReminder = auth()->user()?->subscriptionReminder();
        $subKey = $subReminder ? $subReminder['stage'] . '@' . auth()->user()->subscription_ends_at->format('Y-m-d') : null;
        $showSubToast = $subReminder && !in_array($subKey, session('sub_reminders_seen', []), true);
        if ($showSubToast) {
            session()->push('sub_reminders_seen', $subKey);
        }
    @endphp
    @if($showSubToast)
        <div class="app-toast app-toast-{{ $subReminder['tone'] }}" role="{{ $subReminder['tone'] === 'danger' ? 'alert' : 'status' }}" data-autohide="false">
            <div class="app-toast-icon"><i class="bi bi-alarm-fill"></i></div>
            <div class="app-toast-content">
                <div class="app-toast-title">{{ $subReminder['title'] }}</div>
                <div class="app-toast-body">{{ $subReminder['message'] }}</div>
                <a href="{{ route('workshop.subscription.renew') }}" class="btn btn-sm btn-primary mt-2"><i class="bi bi-arrow-repeat"></i> جدد الاشتراك</a>
            </div>
            <button type="button" class="app-toast-close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>
        </div>
    @endif

    @if($errors->any())
        <div class="app-toast app-toast-danger" role="alert" data-autohide="false">
            <div class="app-toast-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="app-toast-content">
                <div class="app-toast-title">
                    {{ $errors->count() === 1 ? 'راجع البيانات المدخلة' : 'فيه ' . $errors->count() . ' أخطاء محتاجة مراجعة' }}
                </div>
                <ul class="app-toast-body mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="app-toast-close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>
        </div>
    @endif
</div>

<script>
    (function () {
        const stack = document.getElementById('toastStack');
        const DURATION = 5000;

        function dismiss(t) {
            if (t.classList.contains('is-leaving')) return;
            t.classList.add('is-leaving');
            t.addEventListener('animationend', () => t.remove(), { once: true });
        }

        function wire(t) {
            t.querySelector('.app-toast-close')?.addEventListener('click', () => dismiss(t));
            if (t.dataset.autohide !== 'true') return;
            const bar = t.querySelector('.app-toast-progress');
            let left = DURATION, started = Date.now(), timer;
            const run = () => { started = Date.now(); bar && (bar.style.animationPlayState = 'running'); timer = setTimeout(() => dismiss(t), left); };
            const pause = () => { clearTimeout(timer); left -= Date.now() - started; bar && (bar.style.animationPlayState = 'paused'); };
            bar && (bar.style.animationDuration = DURATION + 'ms');
            t.addEventListener('mouseenter', pause);
            t.addEventListener('mouseleave', run);
            run();
        }

        stack.querySelectorAll('.app-toast').forEach(wire);

        // Use from any page: notify('success', 'تم الحفظ') or notify('danger', 'رسالة', 'عنوان')
        window.notify = function (tone, body, title) {
            const meta = {
                success: ['تمت العملية بنجاح', 'bi-check-circle-fill'],
                warning: ['تنبيه', 'bi-exclamation-triangle-fill'],
                danger: ['حدث خطأ', 'bi-x-circle-fill'],
                info: ['معلومة', 'bi-info-circle-fill'],
            }[tone] || ['', 'bi-bell-fill'];
            const t = document.createElement('div');
            t.className = 'app-toast app-toast-' + tone;
            t.setAttribute('role', tone === 'danger' ? 'alert' : 'status');
            t.dataset.autohide = tone === 'success' || tone === 'info' ? 'true' : 'false';
            t.innerHTML = '<div class="app-toast-icon"><i class="bi ' + meta[1] + '"></i></div>' +
                '<div class="app-toast-content"><div class="app-toast-title"></div><div class="app-toast-body"></div></div>' +
                '<button type="button" class="app-toast-close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button>' +
                (t.dataset.autohide === 'true' ? '<div class="app-toast-progress"></div>' : '');
            t.querySelector('.app-toast-title').textContent = title || meta[0];
            t.querySelector('.app-toast-body').textContent = body;
            stack.appendChild(t);
            wire(t);
        };
    })();
</script>
