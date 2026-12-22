<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\ServiceProvider;
use Psr\Http\Message\RequestInterface;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (['checkout'=>12, 'payment-retry'=>10, 'merchant-login'=>6, 'refund'=>8] as $name=>$limit) {
            RateLimiter::for($name, static fn ($request) => Limit::perMinute($limit)->by($name.':'.$request->ip()));
        }
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Atlas has a stable public endpoint. The sandbox may be hosted on a
        // local port during development. Only that exact origin may be remapped.
        $origin = (string) config('marketdesk.atlas_origin');
        if ($origin !== 'https://atlas.truapi.dev' &&
            ! preg_match('~^http://127\.0\.0\.1:[0-9]{1,5}$~D', $origin)) {
            throw new \RuntimeException('Set ATLAS_ORIGIN to the approved HTTPS endpoint or a local loopback port.');
        }
        Http::globalRequestMiddleware(static function (RequestInterface $request) use ($origin) {
            $uri = $request->getUri();
            if ($uri->getScheme() === 'https' && $uri->getHost() === 'atlas.truapi.dev'
                && $uri->getPort() === null && $origin !== 'https://atlas.truapi.dev') {
                $local = parse_url($origin);
                return $request->withUri($uri->withScheme('http')->withHost('127.0.0.1')->withPort($local['port']));
            }
            return $request;
        });
    }
}
