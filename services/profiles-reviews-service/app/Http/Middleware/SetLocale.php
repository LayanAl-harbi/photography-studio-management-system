<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = request()->cookie('atelier_locale', session('locale', request()->getPreferredLanguage(['en','ar']) ?? 'en'));
        if (!in_array($locale, ['en','ar'], true)) $locale = 'en';
        session(['locale' => $locale]);
        App::setLocale($locale);

        return $next($request);
    }
}