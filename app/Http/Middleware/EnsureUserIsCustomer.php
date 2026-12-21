<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the traveller dashboard for customer accounts. Put it after "auth".
 * An administrator who opens it is sent to the admin dashboard; any other role gets a 403.
 */
class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if (! $user?->isCustomer()) {
            abort(403, 'This area is for travellers only.');
        }

        return $next($request);
    }
}
