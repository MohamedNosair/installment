<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'workshops_count' => User::where('role', 'workshop')->count(),
            'active_workshops' => User::where('role', 'workshop')->where('is_active', true)->where('subscription_ends_at', '>', now())->count(),
            'total_revenue' => Subscription::where('status', 'paid')->sum('amount'),
            'pending_subscriptions' => Subscription::where('status', 'pending')->count(),
        ];

        $recentWorkshops = User::where('role', 'workshop')
            ->latest()
            ->take(10)
            ->get();

        $pendingSubscriptions = Subscription::with('user')
            ->where('status', 'pending')
            ->latest()
            ->take(10)
            ->get();

        // Last 6 months: paid subscription revenue and new workshop sign-ups.
        $start = now()->startOfMonth()->subMonths(5);
        $months = collect(range(0, 5))->map(fn ($i) => $start->copy()->addMonths($i));

        $revenueByMonth = Subscription::where('status', 'paid')
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'amount'])
            ->groupBy(fn ($r) => $r->created_at->format('Y-m'))
            ->map->sum('amount');

        $signupsByMonth = User::where('role', 'workshop')
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->groupBy(fn ($r) => $r->created_at->format('Y-m'))
            ->map->count();

        $chart = [
            'labels' => $months->map(fn ($m) => $m->locale('ar')->translatedFormat('F'))->values(),
            'revenue' => $months->map(fn ($m) => round((float) ($revenueByMonth[$m->format('Y-m')] ?? 0), 2))->values(),
            'signups' => $months->map(fn ($m) => (int) ($signupsByMonth[$m->format('Y-m')] ?? 0))->values(),
        ];

        return view('admin.dashboard', compact('stats', 'recentWorkshops', 'pendingSubscriptions', 'chart'));
    }
}
