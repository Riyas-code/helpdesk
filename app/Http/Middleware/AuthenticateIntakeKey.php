<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Organization;

class AuthenticateIntakeKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-Intake-Key');

        $organization = $key
            ? Organization::where('intake_key_hash', hash('sha256', $key))->first()
            : null;

        if (! $organization) {
            return response()->json(['message' => 'Invalid or missing intake key.'], 401);
        }

        $request->attributes->set('intake_organization', $organization);

        return $next($request);
    }
}
