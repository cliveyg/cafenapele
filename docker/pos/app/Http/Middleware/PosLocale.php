<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Igniter\Flame\Support\Facades\Igniter;
use Illuminate\Http\Request;

class PosLocale
{
    public function handle(Request $request, Closure $next)
    {
        if (Igniter::hasDatabase() && app('admin.auth')->isLogged() && $locale = app('admin.auth')->user()->getLocale()) {
            app('translator.localization')->setLocale($locale);
        }

        return $next($request);
    }
}
