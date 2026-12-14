<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// Clean any buffered output (BOM, stray characters, etc.)
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start();

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
      $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'pizi.auth' => \App\Http\Middleware\PiziAuthenticate::class,
            'manager.api' => \App\Http\Middleware\ManagerApiAccess::class,
            'tenant.journey' => \App\Http\Middleware\EnsureTenantJourneyComplete::class,
            'owner.paid' => \App\Http\Middleware\EnsureOwnerHasPaid::class,
            'feature' => \App\Http\Middleware\CheckFeature::class,
        ]);
        
        // CRITICAL: Clean output before any response
        $middleware->append(\App\Http\Middleware\CleanOutput::class);
        $middleware->append(\App\Http\Middleware\NoIndexOutsideLive::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                $status = 500;
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                    $status = $e->getStatusCode();
                } elseif ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    $status = 401;
                } elseif ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'errors' => $e->errors(),
                    ], 422);
                }
                // A server error never shows its internals (SQL, file paths) to the app in production;
                // the real error is still written to the log.
                $message = ($status >= 500 && !config('app.debug'))
                    ? 'Something went wrong. Please try again.'
                    : ($e->getMessage() ?: 'Server error');

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], $status);
            }
            return null;
        });
    })->create();

// Live and test each run with their own env file, picked from the folder the
// app is running in (see bootstrap/pick-env.php) so a deploy can never swap them.
if ($envFile = (require __DIR__.'/pick-env.php')($app->basePath())) {
    $app->useEnvironmentPath(dirname($envFile));
    $app->loadEnvironmentFrom(basename($envFile));
}

return $app;