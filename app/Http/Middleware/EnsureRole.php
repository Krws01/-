<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            Log::channel('security')->notice('authorization.inactive_account', [
                'user_id' => $user?->id,
                'route' => $request->route()?->getName(),
                'ip' => $request->ip(),
            ]);

            abort(403, 'الحساب غير مفعّل.');
        }
        if ($roles && !in_array($user->role, $roles, true)) {
            Log::channel('security')->warning('authorization.role_denied', [
                'user_id' => $user->id,
                'role' => $user->role,
                'route' => $request->route()?->getName(),
                'ip' => $request->ip(),
            ]);

            abort(403, 'ليست لديك صلاحية لهذه الصفحة.');
        }

        return $next($request);
    }
}
