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
        if (strtolower($request->getHost()) === 'localhost') {
            return redirect()->away($this->canonicalUrl($request));
        }

        $locale = $request->cookie('atelier_locale')
            ?? $request->session()->get('locale')
            ?? $request->getPreferredLanguage(self::SUPPORTED_LOCALES)
            ?? config('app.locale', 'en');

        $locale = in_array($locale, self::SUPPORTED_LOCALES, true)
            ? $locale
            : config('app.locale', 'en');

        $request->session()->put('locale', $locale);
        App::setLocale($locale);

        $response = $next($request);

        if ($this->hasLocaleCookie($response)) {
            return $response;
        }

        return $response->withCookie(cookie(
            'atelier_locale',
            $locale,
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'Lax',
        ));
    }

    private function hasLocaleCookie(Response $response): bool
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'atelier_locale') {
                return true;
            }
        }

        return false;
    }

    private function canonicalUrl(Request $request): string
    {
        $port = $request->getPort();
        $port = in_array($port, [80, 443], true) ? '' : ':' . $port;

        return $request->getScheme() . '://127.0.0.1' . $port . $request->getRequestUri();
    }
}
