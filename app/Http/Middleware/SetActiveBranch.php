<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetActiveBranch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isWorkshop()) {
            return $next($request);
        }

        // لو مفيش فرع نشط في الـ session، استخدم الفرع المحفوظ في اليوزر
        if (!session()->has('active_branch_id')) {
            $branchId = $user->active_branch_id;

            // لو مفيش فرع محفوظ، استخدم أول فرع لليوزر
            if (!$branchId) {
                $branch = Branch::where('user_id', $user->id)->first();
                $branchId = $branch?->id;

                if ($branchId) {
                    $user->update(['active_branch_id' => $branchId]);
                }
            }

            if ($branchId) {
                session(['active_branch_id' => $branchId]);
            }
        } else {
            // تأكد إن الفرع اللي في الـ session تابع لليوزر ده
            $branchId = session('active_branch_id');
            $valid = Branch::where('id', $branchId)->where('user_id', $user->id)->exists();

            if (!$valid) {
                $branch = Branch::where('user_id', $user->id)->first();
                $branchId = $branch?->id;
                session(['active_branch_id' => $branchId]);
                $user->update(['active_branch_id' => $branchId]);
            }
        }

        return $next($request);
    }
}
