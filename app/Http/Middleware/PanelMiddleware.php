<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PanelMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $panel): Response
    {

        if (! auth()->check()) {
            return redirect()->route('login');
        }

        // Login disabled after the session started → sign out immediately.
        // Also runs on every Livewire update (persistent middleware, see
        // AppServiceProvider), so an already-open page can't keep acting.
        $status = auth()->user()->status;
        if ($status && ! $status->isActive()) {
            auth()->guard('web')->logout();
            session()->invalidate();
            session()->regenerateToken();

            return redirect()->route($panel === 'admin' ? 'admin.login' : 'login')
                ->withErrors(['email' => __('This account has been disabled. Please contact the administrator.')]);
        }

        if (! auth()->user()->hasPanel($panel)) {
            abort(403, "Access Denied: You do not have {$panel} panel access to this panel.");
        }

        return $next($request);
    }
}
