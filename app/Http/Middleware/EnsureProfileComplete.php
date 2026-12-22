<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** أي مستخدم لم يكمل بياناته يُحوَّل لصفحة الملف الشخصي قبل استخدام التطبيق. */
class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->isProfileComplete()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'أكمل بياناتك الشخصية أولاً.'], 409);
            }

            return redirect()->route('profile.edit')
                ->with('warning', 'أهلاً بك! أكمل بياناتك الشخصية أولاً لتتمكن من استخدام التطبيق.');
        }

        return $next($request);
    }
}
