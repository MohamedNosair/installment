@extends(Auth::user()->isAdmin() ? 'layouts.admin' : 'layouts.workshop')

@php
    $isWorkshop = $user->isWorkshop();
    $daysLeft = $isWorkshop ? $user->subscriptionDaysLeft() : null;
    $pwErrors = $errors->getBag('updatePassword');
@endphp

@section('page-title')
    <div class="page-heading">
        <h4 class="mb-0">الملف الشخصي</h4>
        <div class="text-muted small mt-1">بيانات حسابك وأمان الدخول</div>
    </div>
@endsection

@section('content')
    {{-- Profile header --}}
    <div class="card profile-hero mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="profile-avatar">{{ mb_substr($user->name, 0, 1) }}</div>
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="mb-0 fw-bold">{{ $user->name }}</h5>
                        <span class="badge bg-primary-subtle text-primary-emphasis">{{ $user->isAdmin() ? 'مدير النظام' : 'صاحب ورشة' }}</span>
                        @if($isWorkshop)
                            @if($user->hasActiveSubscription())
                                <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-patch-check"></i> اشتراك فعّال · {{ $daysLeft }} يوم</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger-emphasis">اشتراك منتهي</span>
                            @endif
                        @endif
                    </div>
                    <div class="profile-meta mt-2">
                        <span><i class="bi bi-envelope"></i> {{ $user->email }}</span>
                        @if($user->phone)<span><i class="bi bi-telephone"></i> <span dir="ltr">{{ $user->phone }}</span></span>@endif
                        @if($user->shop_name)<span><i class="bi bi-shop"></i> {{ $user->shop_name }}</span>@endif
                        <span><i class="bi bi-calendar3"></i> عضو من {{ $user->created_at->locale('ar')->translatedFormat('F Y') }}</span>
                    </div>
                </div>
                @if($stats)
                    <div class="profile-stats">
                        <div><div class="value">{{ $stats['branches'] }}</div><div class="label">فروع</div></div>
                        <div><div class="value">{{ number_format($stats['customers']) }}</div><div class="label">عملاء</div></div>
                        <div><div class="value">{{ number_format($stats['invoices']) }}</div><div class="label">فواتير</div></div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- Account details --}}
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-person-vcard"></i> بيانات الحساب</h6>
                    <div class="text-muted small">الاسم والإيميل اللي بتدخل بيه{{ $isWorkshop ? '، وبيانات الورشة اللي بتظهر للعملاء' : '' }}</div>
                </div>
                <div class="card-body">
                    <form method="post" action="{{ route('profile.update') }}" id="profileForm">
                        @csrf
                        @method('patch')

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">الاسم</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr" autocomplete="email">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            @if($isWorkshop)
                                <div class="col-12"><div class="form-section-title">بيانات الورشة</div></div>
                                <div class="col-md-6">
                                    <label for="shop_name" class="form-label">اسم الورشة</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-shop"></i></span>
                                        <input type="text" class="form-control @error('shop_name') is-invalid @enderror" id="shop_name" name="shop_name" value="{{ old('shop_name', $user->shop_name) }}" placeholder="مثلاً: ورشة الأمل">
                                        @error('shop_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">رقم التليفون</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" dir="ltr" placeholder="01xxxxxxxxx">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">العنوان</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                        <input type="text" class="form-control @error('address') is-invalid @enderror" id="address" name="address" value="{{ old('address', $user->address) }}" placeholder="المدينة، الشارع">
                                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="form-actions">
                            <span class="text-muted small" id="profileDirty" hidden><i class="bi bi-dot"></i> فيه تغييرات لسه ما اتحفظتش</span>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> حفظ التغييرات</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Password --}}
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="bi bi-shield-lock"></i> تغيير كلمة المرور</h6>
                    <div class="text-muted small">استخدم كلمة مرور قوية: 8 حروف على الأقل وفيها أرقام ورموز</div>
                </div>
                <div class="card-body">
                    @if($pwErrors->any())
                        <div class="alert alert-danger py-2 small mb-3"><i class="bi bi-exclamation-circle"></i> {{ $pwErrors->first() }}</div>
                    @endif
                    <form method="post" action="{{ route('password.update') }}">
                        @csrf
                        @method('put')

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                                <div class="input-group">
                                    <input type="password" class="form-control @if($pwErrors->has('current_password')) is-invalid @endif" id="current_password" name="current_password" autocomplete="current-password" required>
                                    <button type="button" class="btn btn-outline-secondary pw-toggle" aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">كلمة المرور الجديدة</label>
                                <div class="input-group">
                                    <input type="password" class="form-control @if($pwErrors->has('password')) is-invalid @endif" id="password" name="password" autocomplete="new-password" required minlength="8">
                                    <button type="button" class="btn btn-outline-secondary pw-toggle" aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button>
                                </div>
                                <div class="pw-strength mt-2" id="pwStrength">
                                    <div class="meter meter-thin"><div class="meter-fill" style="width:0"></div></div>
                                    <div class="small text-muted mt-1" id="pwStrengthLabel">&nbsp;</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">تأكيد كلمة المرور الجديدة</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                                    <button type="button" class="btn btn-outline-secondary pw-toggle" aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button>
                                </div>
                                <div class="small mt-2" id="pwMatch">&nbsp;</div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-dark"><i class="bi bi-key"></i> تغيير كلمة المرور</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if($isWorkshop)
                {{-- Subscription --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0"><i class="bi bi-credit-card"></i> الاشتراك</h6>
                            <a href="{{ route('workshop.subscription.index') }}" class="small text-decoration-none">التفاصيل <i class="bi bi-arrow-left"></i></a>
                        </div>
                        @if($user->subscription_ends_at)
                            <div class="d-flex align-items-baseline gap-2">
                                <span class="fs-3 fw-bold">{{ max($daysLeft, 0) }}</span><span class="text-muted">يوم متبقي</span>
                            </div>
                            <div class="text-muted small">{{ $user->hasActiveSubscription() ? 'ينتهي في' : 'انتهى في' }} {{ $user->subscription_ends_at->format('Y-m-d') }}</div>
                        @else
                            <div class="text-muted">مفيش اشتراك</div>
                        @endif
                        <a href="{{ route('workshop.subscription.renew') }}" class="btn btn-outline-primary btn-sm w-100 mt-3"><i class="bi bi-arrow-repeat"></i> تجديد الاشتراك</a>
                    </div>
                </div>

                {{-- Branches --}}
                <div class="card mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-building"></i> الفروع</h6>
                        <a href="{{ route('workshop.branches.index') }}" class="small text-decoration-none">إدارة الفروع <i class="bi bi-arrow-left"></i></a>
                    </div>
                    <div class="list-group list-group-flush">
                        @forelse($branches as $branch)
                            <div class="list-group-item d-flex align-items-center gap-2">
                                <span class="bell-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-shop-window"></i></span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $branch->name }}</div>
                                    @if($branch->address)<div class="text-muted small text-truncate">{{ $branch->address }}</div>@endif
                                </div>
                                @if($branch->id === $user->active_branch_id)
                                    <span class="badge bg-success-subtle text-success-emphasis">الحالي</span>
                                @elseif(!$branch->is_active)
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis">موقوف</span>
                                @endif
                            </div>
                        @empty
                            <div class="list-group-item text-muted small text-center py-3">لسه مفيش فروع</div>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Security --}}
            <div class="card">
                <div class="card-body">
                    <h6 class="mb-3"><i class="bi bi-shield-check"></i> أمان الحساب</h6>
                    <ul class="security-list">
                        <li><i class="bi bi-check-circle-fill text-success"></i> كلمة المرور محفوظة بشكل مشفّر</li>
                        <li>
                            @if($user->email_verified_at)
                                <i class="bi bi-check-circle-fill text-success"></i> الإيميل متأكد منه
                            @else
                                <i class="bi bi-exclamation-circle-fill text-warning"></i> الإيميل لسه ما اتأكدش
                            @endif
                        </li>
                        <li><i class="bi bi-clock-history text-muted"></i> آخر تعديل على الحساب {{ $user->updated_at?->locale('ar')->diffForHumans() }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            // Show / hide password fields.
            document.querySelectorAll('.pw-toggle').forEach(btn => btn.addEventListener('click', () => {
                const input = btn.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                btn.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
            }));

            // Password strength + confirmation match.
            const pw = document.getElementById('password');
            const confirm = document.getElementById('password_confirmation');
            const fill = document.querySelector('#pwStrength .meter-fill');
            const label = document.getElementById('pwStrengthLabel');
            const match = document.getElementById('pwMatch');
            const levels = [
                ['ضعيفة جداً', '#dc2626'], ['ضعيفة', '#f97316'], ['متوسطة', '#f59e0b'], ['قوية', '#16a34a'], ['قوية جداً', '#15803d'],
            ];
            const checkMatch = () => {
                if (!confirm.value) { match.innerHTML = '&nbsp;'; return; }
                const ok = confirm.value === pw.value;
                match.className = 'small mt-2 ' + (ok ? 'text-success' : 'text-danger');
                match.innerHTML = ok ? '<i class="bi bi-check-circle"></i> متطابقة' : '<i class="bi bi-x-circle"></i> مش متطابقة';
            };
            pw.addEventListener('input', () => {
                const v = pw.value;
                if (!v) { fill.style.width = '0'; label.innerHTML = '&nbsp;'; checkMatch(); return; }
                let score = 0;
                if (v.length >= 8) score++;
                if (v.length >= 12) score++;
                if (/[a-z]/i.test(v) && /\d/.test(v)) score++;
                if (/[^a-z0-9]/i.test(v)) score++;
                if (v.length < 8) score = 0;
                const [text, color] = levels[score];
                fill.style.width = ((score + 1) * 20) + '%';
                fill.style.background = color;
                label.textContent = 'قوة كلمة المرور: ' + text + (v.length < 8 ? ' (لازم 8 حروف على الأقل)' : '');
                label.style.color = color;
                checkMatch();
            });
            confirm.addEventListener('input', checkMatch);

            // Unsaved-changes hint on the account form.
            const form = document.getElementById('profileForm');
            const hint = document.getElementById('profileDirty');
            const initial = new FormData(form);
            form.addEventListener('input', () => {
                const now = new FormData(form);
                hint.hidden = [...initial.keys()].every(k => initial.get(k) === now.get(k));
            });
        })();
    </script>
@endsection
