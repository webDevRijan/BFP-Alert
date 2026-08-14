<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return new JsonResponse([
                'message' => 'Authentication is required.',
            ], 401);
        }

        if (!$user->is_active) {
            $user->tokens()->delete();

            return new JsonResponse([
                'message' => 'Your account has been deactivated.',
            ], 403);
        }

        if (!$user->hasAnyRole($roles)) {
            return new JsonResponse([
                'message' => 'You do not have permission to access this resource.',
                'required_roles' => $roles,
            ], 403);
        }

        return $next($request);
    }
}
