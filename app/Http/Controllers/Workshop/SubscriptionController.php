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

        $tz = 'Africa/Cairo';
        $today = now($tz)->startOfDay();
        $ends = $user->subscription_ends_at?->copy()->timezone($tz)->startOfDay();
        $daysLeft = $user->subscriptionDaysLeft();

        // Current period: from the latest paid subscription that has started, else from sign-up (trial).
        $periodStart = Subscription::where('user_id', $user->id)->where('status', 'paid')
            ->where('start_date', '<=', now())->latest('start_date')->value('start_date');
        $periodStart = ($periodStart ? \Illuminate\Support\Carbon::parse($periodStart) : $user->created_at)
            ->copy()->timezone($tz)->startOfDay();

        $period = null;
        if ($ends) {
            $total = max((int) round($periodStart->diffInDays($ends)), 1);
            $left = max(min($daysLeft, $total), 0);
            $period = ['total' => $total, 'left' => $left, 'used' => $total - $left];
        }

        // Expiry reminders: when each one is due and whether it has been reached.
        $reminders = collect(\App\Models\User::SUBSCRIPTION_REMINDER_DAYS)->map(fn ($d) => [
            'days' => $d,
            'date' => $ends?->copy()->subDays($d),
            'reached' => $ends && $daysLeft !== null && $daysLeft <= $d,
        ]);
        $currentReminder = $user->subscriptionReminder();

        $pendingRequest = Subscription::where('user_id', $user->id)->where('status', 'pending')->latest()->first();

        $totals = [
            'paid' => (float) Subscription::where('user_id', $user->id)->where('status', 'paid')->sum('amount'),
            'count' => Subscription::where('user_id', $user->id)->count(),
        ];

        return view('workshop.subscription.index', compact(
            'user', 'subscriptions', 'daysLeft', 'period', 'reminders', 'currentReminder', 'pendingRequest', 'totals'
        ));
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
