{{-- Time-of-day greeting with a smiling cartoon mascot. The server renders Cairo time; the script re-checks with the visitor's own clock. --}}
@php
    $h = now('Africa/Cairo')->hour;
    $period = $h >= 5 && $h < 12 ? 'morning' : ($h >= 12 && $h < 17 ? 'day' : 'evening');
    $greetings = ['morning' => 'صباح الخير', 'day' => 'نهارك سعيد', 'evening' => 'مساء الخير'];
@endphp

<div class="greeting d-flex align-items-center gap-2" data-period="{{ $period }}">
    <svg class="greeting-mascot" viewBox="0 0 72 64" width="52" height="46" aria-hidden="true">
        {{-- sun (morning / day) --}}
        <g class="mascot-sun">
            <g stroke="#FFB703" stroke-width="2" stroke-linecap="round">
                <line x1="11" y1="1" x2="11" y2="4"/><line x1="11" y1="18" x2="11" y2="21"/>
                <line x1="1" y1="11" x2="4" y2="11"/><line x1="18" y1="11" x2="21" y2="11"/>
                <line x1="4" y1="4" x2="6" y2="6"/><line x1="16" y1="16" x2="18" y2="18"/>
                <line x1="4" y1="18" x2="6" y2="16"/><line x1="16" y1="6" x2="18" y2="4"/>
            </g>
            <circle cx="11" cy="11" r="5" fill="#FFB703"/>
        </g>
        {{-- moon (evening) --}}
        <g class="mascot-moon">
            <path d="M14 2a9 9 0 1 0 6 14 7 7 0 1 1-6-14z" fill="#94A3B8"/>
            <circle cx="22" cy="4" r="1" fill="#CBD5E1"/>
        </g>

        {{-- face --}}
        <circle cx="34" cy="36" r="22" fill="#FFD166" stroke="#E9A800" stroke-width="2"/>
        <path d="M23 33q4-5 8 0M37 33q4-5 8 0" fill="none" stroke="#3B2F2F" stroke-width="2.6" stroke-linecap="round"/>
        <ellipse cx="22" cy="41" rx="3.6" ry="2.3" fill="#FF8FA3" opacity=".75"/>
        <ellipse cx="46" cy="41" rx="3.6" ry="2.3" fill="#FF8FA3" opacity=".75"/>
        <path d="M25 41q9 11 18 0z" fill="#7A2E2E"/>
        <path d="M29.5 45.5q4.5 3 9 0q-4.5-2.5-9 0z" fill="#FF6B81"/>

        {{-- waving hand --}}
        <g class="mascot-hand">
            <circle cx="63" cy="30" r="5.5" fill="#FFD166" stroke="#E9A800" stroke-width="2"/>
        </g>
    </svg>
    <h4 class="mb-0"><span class="greeting-text">{{ $greetings[$period] }}</span>، {{ $name }}</h4>
</div>

@once
    @push('styles')
        <style>
            .greeting-mascot { flex-shrink: 0; overflow: visible; }
            .greeting[data-period="evening"] .mascot-sun,
            .greeting:not([data-period="evening"]) .mascot-moon { display: none; }
            .mascot-hand { transform-origin: 58px 38px; animation: mascot-wave 2.4s ease-in-out infinite; }
            .mascot-sun { transform-origin: 11px 11px; animation: mascot-spin 12s linear infinite; }
            @keyframes mascot-wave { 0%, 60%, 100% { transform: rotate(0); } 10%, 30%, 50% { transform: rotate(-18deg); } 20%, 40% { transform: rotate(12deg); } }
            @keyframes mascot-spin { to { transform: rotate(360deg); } }
            @media (prefers-reduced-motion: reduce) { .mascot-hand, .mascot-sun { animation: none; } }
        </style>
    @endpush
    @push('scripts')
        <script>
            (function () {
                const greetings = { morning: 'صباح الخير', day: 'نهارك سعيد', evening: 'مساء الخير' };
                const update = () => {
                    const h = new Date().getHours();
                    const p = h >= 5 && h < 12 ? 'morning' : (h >= 12 && h < 17 ? 'day' : 'evening');
                    document.querySelectorAll('.greeting').forEach(el => {
                        el.dataset.period = p;
                        el.querySelector('.greeting-text').textContent = greetings[p];
                    });
                };
                update();
                setInterval(update, 60000);
            })();
        </script>
    @endpush
@endonce
