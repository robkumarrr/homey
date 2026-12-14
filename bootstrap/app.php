<?php

use App\Http\Middleware\AddLogContext;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            ResolveTenant::class,
            AddLogContext::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveTenant::class,
        );

        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: AddLogContext::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         * A record that isn't found (often another family's, ADR 0006) or a
         * refused permission logs one warning line instead of being ignored.
         */
        $exceptions->stopIgnoring([RecordsNotFoundException::class, ModelNotFoundException::class, AuthorizationException::class]);

        $exceptions->report(function (ModelNotFoundException $e) {
            Log::warning('record.not_found', ['model' => class_basename($e->getModel()), 'ids' => $e->getIds()]);

            return false;
        });

        $exceptions->report(function (AuthorizationException $e) {
            Log::warning('request.forbidden', ['message' => $e->getMessage()]);

            return false;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
