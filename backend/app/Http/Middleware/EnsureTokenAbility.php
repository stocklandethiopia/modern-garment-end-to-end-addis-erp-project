<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();
        $identityIsActive = $user !== null && DB::connection('pgsql')
            ->table('users')
            ->where('id', $user->getAuthIdentifier())
            ->where('status', 'ACTIVE')
            ->exists();

        if ($user === null || ! $identityIsActive || ! $user->tokenCan($ability)) {
            return response()->json(['message' => 'The access token does not grant this operation.'], 403);
        }

        return $next($request);
    }
}
