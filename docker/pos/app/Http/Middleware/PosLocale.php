<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PosLocale
{
    public function handle(Request $request, Closure $next)
    {
        if (app('admin.auth')->isLogged() && $locale = app('admin.auth')->user()->getLocale()) {
            app('translator.localization')->setLocale($locale);
        }

        return $next($request);
    }
}
