<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [\App\Http\Middleware\CancelExpiredOrders::class]);
        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Jaring pengaman: data yang ditolak database (kembar atau masih terpakai)
        // tampil sebagai pesan biasa, bukan layar error. Tetap tercatat di log.
        $exceptions->render(function (\Illuminate\Database\QueryException $e, \Illuminate\Http\Request $request) {
            if (($e->errorInfo[0] ?? null) !== '23000' || $request->isMethod('get') || $request->expectsJson()) {
                return null;
            }

            $pesan = 'Data tidak bisa disimpan atau dihapus karena sudah dipakai di data lain atau sama dengan data yang ada.';

            return back()->withInput($request->except('password', 'password_confirmation', 'current_password'))
                ->withErrors(['data' => $pesan])
                ->with('error', $pesan);
        });
    })->create();
