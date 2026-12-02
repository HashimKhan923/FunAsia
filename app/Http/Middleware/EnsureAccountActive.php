<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a member staff have suspended or banned, with a short explanation on the login page.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && ! $user->isActive()) {
            $message = $user->isBanned()
                ? __('This account has been closed for breaking the community guidelines.')
                : __('This account is suspended until :date.', ['date' => $user->suspended_until?->isoFormat('LL')]);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect()->route('login')->with('status', $message);
        }

        return $next($request);
    }
}
