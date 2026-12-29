<?php

use App\Http\Middleware\NoCache;
use App\Http\Middleware\CheckAdminRole;
use App\Http\Middleware\EnsureCustomerAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException; // Tambahkan import ini

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {

        // Route middleware aliases used in routes/web.php
        $middleware->alias([
            'superadmin.audit' => \App\Http\Middleware\AuditSuperadminActions::class,
            'nocache' => NoCache::class,
            'confirm.delete' => \App\Http\Middleware\ConfirmDeletion::class,
            'role' => CheckAdminRole::class,
            'customer.only' => EnsureCustomerAccount::class,
            'document.locale' => \App\Http\Middleware\DocumentLocale::class,
        ]);

        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);

        // Proteksi Redirect jika user mencoba masuk url secure tanpa login
        $middleware->redirectGuestsTo(function ($request) {
            // Admin area → admin login
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            // Everything else → customer login
            return route('customer.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // MENANGANI PAGE EXPIRED (419) AGAR LEBIH PROFESIONAL
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() === 419) {

                // Expired admin page → admin login
                if ($request->is('admin') || $request->is('admin/*')) {
                    return redirect()
                        ->route('admin.login')
                        ->with('error', 'Your session has expired due to inactivity. Please log in again.');
                }

                // Otherwise → customer login
                return redirect()
                    ->route('customer.login')
                    ->with('error', 'Your session has expired due to inactivity. Please log in again.');
            }
        });
    })->create();
