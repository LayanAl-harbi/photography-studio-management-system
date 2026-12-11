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
        if (!$request->is('api/*') && strtolower($request->getHost()) === 'localhost') {
            return redirect()->away($this->canonicalUrl($request));
        }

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
        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        $response = $next($request);

        return $this->hasLocaleCookie($response)
            ? $response
            : $response->withCookie($this->localeCookie($request, $locale));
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

    private function localeCookie(Request $request, string $locale): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie(
            'atelier_locale',
            $locale,
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'Lax',
        );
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
