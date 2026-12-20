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

        return view('admin.dashboard', compact('stats', 'recentWorkshops', 'pendingSubscriptions'));
    }
}
