<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Dipasang setelah auth:api. Contoh: role:creator atau role:creator,user
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!auth('api')->user()->hasRole(...$roles)) {
            return response()->json([
                'message' => 'Forbidden: role Anda tidak memiliki akses ke endpoint ini',
            ], 403);
        }

            return $next($request);
    }
}
