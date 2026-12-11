<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectIfWorker
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->isWorker()) {
            return redirect()->route('work.index');
        }

        return $next($request);
    }
}
