<?php

namespace App\Http\Middleware;

use App\Support\Roles;
use Closure;
use Illuminate\Http\Request;

class EnsureAbility
{
    public function handle(Request $request, Closure $next, string $ability)
    {
        $u = $request->user();
        if (!$u || !$u->active || !Roles::allows($u->role, $ability)) {
            return response()->json(['message' => 'Forbidden: missing ability ' . $ability], 403);
        }
        return $next($request);
    }
}
