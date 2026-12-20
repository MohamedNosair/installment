<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isWorkshop() && !$user->hasActiveSubscription()) {
            return redirect()->route('workshop.subscription.index')
                ->with('warning', 'اشتراكك منتهي. من فضلك جدد الاشتراك عشان تقدر تكمل.');
        }

        return $next($request);
    }
}
