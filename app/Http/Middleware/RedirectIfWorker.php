<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectIfWorker
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && in_array((int) $user->user_type, [6, 7, 8], true)) {
            return redirect()->route('work.index');
        }

        return $next($request);
    }
}
