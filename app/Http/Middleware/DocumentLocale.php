<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Official documents (certificates, process reports, invoices) render in one fixed language. */
class DocumentLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(config('app.document_locale'));

        return $next($request);
    }
}
