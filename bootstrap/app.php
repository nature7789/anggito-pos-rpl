<?php

use App\Http\Middleware\CekRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Middleware pembatas role: ->middleware('role:admin')
        $middleware->alias([
            'role' => CekRole::class,
        ]);

        // Pengguna yang sudah login dan membuka halaman tamu (/login) diarahkan ke dashboard-nya
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->role === 'admin'
            ? route('admin.dashboard')
            : route('kasir.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
