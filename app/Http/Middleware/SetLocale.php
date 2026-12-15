<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = null;

        if ($request->hasSession()) {
            $locale = $request->session()->get('locale');
        }

        if (! is_string($locale) || $locale === '') {
            $cookieLocale = $request->cookie('locale');
            $locale = is_string($cookieLocale) ? $cookieLocale : null;
        }

        if (! is_string($locale) || ! array_key_exists($locale, config('hotel.locales', []))) {
            $locale = (string) config('app.locale', 'en');
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
