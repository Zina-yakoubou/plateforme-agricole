<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDpaHasPrefecture
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('DPA') && $user->prefectureId() === null) {
            abort(403, 'Aucune préfecture ne vous est rattachée. Contactez l’administrateur.');
        }

        return $next($request);
    }
}