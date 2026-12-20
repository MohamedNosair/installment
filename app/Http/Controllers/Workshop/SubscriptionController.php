<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $subscriptions = Subscription::where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        return view('workshop.subscription.index', compact('user', 'subscriptions'));
    }

    public function renew()
    {
        $plans = SubscriptionPlan::where('is_active', true)->get();

        return view('workshop.subscription.renew', compact('plans'));
    }

    public function pay(Request $request)
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);
        $user = auth()->user();

        $startDate = now();
        $endDate = $user->hasActiveSubscription()
            ? $user->subscription_ends_at->addDays($plan->duration_days)
            : now()->addDays($plan->duration_days);

        Subscription::create([
            'user_id' => $user->id,
            'amount' => $plan->price,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'payment_method' => 'manual',
            'status' => 'pending',
            'notes' => 'طلب تجديد - خطة: ' . $plan->name,
        ]);

        return redirect()->route('workshop.subscription.index')
            ->with('success', 'تم إرسال طلب التجديد. سيتم تفعيل اشتراكك بعد تأكيد الدفع من الإدارة.');
    }
}
