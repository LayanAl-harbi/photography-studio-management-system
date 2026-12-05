<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED_LOCALES = ['en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->is('api/*')
            ? $this->localeFromHeader($request->header('Accept-Language'))
            : null;

        $locale ??= $request->cookie('atelier_locale');

        if (!$locale && $request->hasSession()) {
            $locale = $request->session()->get('locale');
        }

        $locale ??= $this->localeFromHeader($request->header('Accept-Language'));
        $locale = in_array($locale, self::SUPPORTED_LOCALES, true)
            ? $locale
            : config('app.locale', 'en');

        App::setLocale($locale);

        return $next($request);
    }

    private function localeFromHeader(?string $header): ?string
    {
        foreach (explode(',', (string) $header) as $language) {
            $locale = substr(strtolower(trim(explode(';', $language)[0])), 0, 2);

            if (in_array($locale, self::SUPPORTED_LOCALES, true)) {
                return $locale;
            }
        }

        return null;
    }
}
