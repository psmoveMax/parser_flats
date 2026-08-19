<?php

namespace App\Http\Middleware;

use App\Support\BootstrapDefaults;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('admin')) {
            return redirect()->route('login', ['next' => $request->getPathInfo()]);
        }

        app(BootstrapDefaults::class)->ensure();

        return $next($request);
    }
}
