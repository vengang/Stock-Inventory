<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{

    public function handle(Request $request, Closure $next, string ...$role): Response
    {
        $user = $request->user();
        // check authenticated user 
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        } 
        // check user role 
        if (!in_array($user->role, $role, true)) {
            return response()->json([
                'message' => 'You do not have permission to perform this action.',
            ], 403);
        }
       
        return $next($request);
    }
}
