<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        // Admin and customer portals can default to different languages; the user's pick (session) wins.
        $default = $request->is('admin', 'admin/*') ? config('app.admin_locale') : config('app.customer_locale');
        $locale = $request->hasSession() ? $request->session()->get('locale', $default) : $default;
        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'en');

        return $next($request);
    }
}
