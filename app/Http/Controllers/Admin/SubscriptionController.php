<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $subscriptions = Subscription::with('user', 'recorder')
            ->latest()
            ->paginate(15);

        return view('admin.subscriptions.index', compact('subscriptions'));
    }

    public function create()
    {
        $workshops = User::where('role', 'workshop')->orderBy('shop_name')->get();
        $plans = SubscriptionPlan::where('is_active', true)->get();

        return view('admin.subscriptions.create', compact('workshops', 'plans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'plan_id' => 'required|exists:subscription_plans,id',
            'payment_method' => 'required|in:manual,electronic',
            'transaction_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);
        $workshop = User::findOrFail($validated['user_id']);

        $startDate = now();
        $endDate = $workshop->hasActiveSubscription()
            ? $workshop->subscription_ends_at->addDays($plan->duration_days)
            : now()->addDays($plan->duration_days);

        Subscription::create([
            'user_id' => $workshop->id,
            'amount' => $plan->price,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'payment_method' => $validated['payment_method'],
            'status' => 'paid',
            'transaction_id' => $validated['transaction_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        $workshop->update(['subscription_ends_at' => $endDate]);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'تم تسجيل الاشتراك وتفعيل الورشة بنجاح');
    }

    public function show(Subscription $subscription)
    {
        $subscription->load('user', 'recorder');

        return view('admin.subscriptions.show', compact('subscription'));
    }

    public function approve(Subscription $subscription)
    {
        $subscription->update(['status' => 'paid', 'recorded_by' => auth()->id()]);

        $workshop = $subscription->user;
        $workshop->update(['subscription_ends_at' => $subscription->end_date]);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'تم تأكيد الاشتراك بنجاح');
    }
}
