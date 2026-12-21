<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ Auth::user()->shop_name ?? 'ورشتي' }} - {{ config('app.name', 'نظام الورش') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background-color: #f4f6f9; }
        .sidebar {
            min-height: 100vh;
            background: #343a40;
            width: 250px;
            position: fixed;
            right: 0;
            top: 0;
            z-index: 100;
            transition: all 0.3s;
        }
        .sidebar .nav-link {
            color: #adb5bd;
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.2s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255,255,255,0.1);
        }
        .sidebar .nav-link i { margin-left: 10px; font-size: 1.1rem; }
        .sidebar-brand {
            padding: 20px;
            color: #fff;
            font-size: 1.1rem;
            font-weight: bold;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        .sidebar-brand small { display: block; font-size: 0.7rem; color: #6c757d; margin-top: 5px; }
        .main-content {
            margin-right: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-card .card-body { padding: 20px; }
        .stat-card .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .table th { font-weight: 600; white-space: nowrap; }
        .badge { font-weight: 500; }
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .main-content { margin-right: 0; }
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v=13" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <button type="button" class="sidebar-toggle" aria-label="القائمة" onclick="document.body.classList.toggle('sidebar-open')"><i class="bi bi-list"></i></button>
    <div class="sidebar-backdrop" onclick="document.body.classList.remove('sidebar-open')"></div>
    <nav class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-shop"></i> {{ Auth::user()->shop_name ?? 'ورشتي' }}
            <small>نظام إدارة الأقساط</small>
        </div>

        {{-- Branch Switcher --}}
        @php
            $userBranches = Auth::user()->branches;
            $activeBranch = $userBranches->firstWhere('id', session('active_branch_id'));
        @endphp
        @if($userBranches->count() > 0)
            <div class="px-3 py-2 border-bottom border-secondary">
                <div class="dropdown">
                    <button class="btn btn-outline-light btn-sm w-100 dropdown-toggle text-start" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-building"></i> {{ $activeBranch->name ?? 'اختر فرع' }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark w-100">
                        @foreach($userBranches as $branch)
                            <li>
                                <form action="{{ route('workshop.branches.switch') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                    <button type="submit" class="dropdown-item {{ $branch->id == session('active_branch_id') ? 'active' : '' }}">
                                        <i class="bi bi-building"></i> {{ $branch->name }}
                                    </button>
                                </form>
                            </li>
                        @endforeach
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('workshop.branches.index') }}">
                                <i class="bi bi-gear"></i> إدارة الفروع
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        @endif

        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('workshop.dashboard') ? 'active' : '' }}" href="{{ route('workshop.dashboard') }}">
                    <i class="bi bi-speedometer2"></i> الرئيسية
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('workshop.customers.*') ? 'active' : '' }}" href="{{ route('workshop.customers.index') }}">
                    <i class="bi bi-people"></i> العملاء
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('workshop.products.*') ? 'active' : '' }}" href="{{ route('workshop.products.index') }}">
                    <i class="bi bi-box-seam"></i> المنتجات
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('workshop.invoices.*') ? 'active' : '' }}" href="{{ route('workshop.invoices.index') }}">
                    <i class="bi bi-file-earmark-text"></i> الفواتير
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('workshop.branches.*') ? 'active' : '' }}" href="{{ route('workshop.branches.index') }}">
                    <i class="bi bi-building"></i> الفروع
                </a>
            </li>
            <li class="nav-item border-top border-secondary mt-2 pt-2">
                <a class="nav-link {{ request()->routeIs('workshop.subscription.*') ? 'active' : '' }}" href="{{ route('workshop.subscription.index') }}">
                    <i class="bi bi-credit-card"></i> اشتراكي
                    @if(Auth::user()->subscription_ends_at && Auth::user()->subscription_ends_at->diffInDays(now()) <= 7 && Auth::user()->subscription_ends_at->isFuture())
                        <span class="badge bg-warning text-dark ms-1">قرب ينتهي</span>
                    @endif
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{ route('profile.edit') }}">
                    <i class="bi bi-person-gear"></i> الملف الشخصي
                </a>
            </li>
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start">
                        <i class="bi bi-box-arrow-right"></i> تسجيل الخروج
                    </button>
                </form>
            </li>
        </ul>
    </nav>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                @yield('page-title')
            </div>
            <div class="d-flex align-items-center gap-2 header-actions">
                @yield('page-actions')
                @php $bellReminder = Auth::user()->subscriptionReminder(); @endphp
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary btn-sm header-bell" data-bs-toggle="dropdown" aria-expanded="false" aria-label="التنبيهات">
                        <i class="bi bi-bell{{ $bellReminder ? '-fill' : '' }}"></i>
                        @if($bellReminder)<span class="header-bell-dot bg-{{ $bellReminder['tone'] }}"></span>@endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end bell-menu p-0">
                        <div class="px-3 py-2 border-bottom fw-semibold small">التنبيهات</div>
                        @if($bellReminder)
                            <a href="{{ route('workshop.subscription.index') }}" class="dropdown-item bell-item">
                                <span class="bell-icon text-{{ $bellReminder['tone'] }} bg-{{ $bellReminder['tone'] }} bg-opacity-10"><i class="bi bi-alarm"></i></span>
                                <span>
                                    <span class="d-block fw-semibold">{{ $bellReminder['title'] }}</span>
                                    <span class="d-block text-muted small text-wrap">{{ $bellReminder['message'] }}</span>
                                </span>
                            </a>
                        @else
                            <div class="text-center text-muted small py-4"><i class="bi bi-bell-slash d-block fs-4 mb-1"></i> مفيش تنبيهات</div>
                        @endif
                    </div>
                </div>
                <div class="user-chip">
                    <span class="avatar">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                    <span class="d-none d-md-inline">{{ Auth::user()->name }}</span>
                </div>
            </div>
        </div>

        @include('partials.notifications')

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/loading.js') }}?v=3"></script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
