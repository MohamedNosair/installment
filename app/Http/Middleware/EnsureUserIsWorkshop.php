<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsWorkshop
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isWorkshop()) {
            abort(403, 'غير مصرح لك بالوصول لهذه الصفحة.');
        }

        return $next($request);
    }
}
