<?php

use App\Http\Middleware\ApiAuthenticate;
use App\Http\Middleware\GuardianMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TeacherMiddleware;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Wasmer Edge connects from a loopback address and sends the visitor's IP in X-Forwarded-For; without it every
        // visitor shares one rate limit and System Logs show the proxy. Only that header is trusted: a forwarded host
        // or scheme would let a request change the links in password-reset emails.
        $middleware->trustProxies(at: ['127.0.0.0/8', '::1'], headers: Request::HEADER_X_FORWARDED_FOR);

        $middleware->replace(Authenticate::class, ApiAuthenticate::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->appendToGroup('api', SecurityHeaders::class);

        $middleware->alias([
            'auth' => ApiAuthenticate::class,
            'guardian' => GuardianMiddleware::class,
            'teacher' => TeacherMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Too many teacher sign-in attempts: show the warning on the login page instead of a bare 429 page.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->routeIs('auth.login.submit') || $request->expectsJson()) {
                return null;
            }

            $seconds = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60));

            return redirect()->route('login')
                ->withErrors(['email' => "Too many sign-in attempts. Please try again in {$seconds} seconds."])
                ->with('login_alert', 'throttled')
                ->withInput($request->only('email'));
        });

        // A form sent from a page left open too long, instead of a bare "Page Expired". Teacher pages usually notice
        // before sending (resources/js/session-guard.js).
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $guestForms = ['auth.login.submit', 'auth.register.submit', 'auth.password.email', 'auth.password.update'];
            if (! $request->user() && ! $request->routeIs($guestForms)) {
                return redirect()->route('login')->with('error', 'You were signed out because there was no activity for a while. Please sign in again.');
            }

            return back()
                ->withInput($request->except(['_token', 'current_password', 'password', 'password_confirmation']))
                ->with('error', 'This page was open for too long. Please check it and try again.');
        });
    })->create();
