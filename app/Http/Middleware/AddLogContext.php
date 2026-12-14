<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tags every log line written during the request with who made it, for which
 * family, and a request ID, so any line can be traced back to its request.
 * Runs after ResolveTenant and before route model binding, so a record that
 * fails to bind is still logged with its context.
 */
class AddLogContext
{
    public function __construct(private Tenant $tenant) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Context::add([
            'request_id' => (string) Str::uuid(),
            'user_id' => $request->user()?->id,
            'family_id' => $this->tenant->resolved() ? $this->tenant->familyId() : null,
            'ip' => $request->ip(),
        ]);

        return $next($request);
    }
}
