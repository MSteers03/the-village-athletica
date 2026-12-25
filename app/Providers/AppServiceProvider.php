<?php

namespace App\Providers;

use Cloudinary\Cloudinary;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Submissions each visitor may send to one form, per minute and per hour.
     */
    public const FORM_LIMIT_PER_MINUTE = 5;

    public const FORM_LIMIT_PER_HOUR = 20;

    public const FORM_LIMIT_MESSAGE = 'You have sent a lot of messages in a short time. Please wait a few minutes and try again, or call us directly.';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Cloudinary client for cloudinary() (app/helpers.php), built from
        // CLOUDINARY_URL, or from CLOUDINARY_KEY, CLOUDINARY_SECRET and
        // CLOUDINARY_CLOUD_NAME when that isn't set (see config/cloudinary.php).
        $this->app->singleton(Cloudinary::class, fn ($app) => new Cloudinary($app['config']->get('cloudinary.cloud_url')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS when NOT in local development
        // This covers production, staging, and Vercel preview deployments
        if (!$this->app->environment('local')) {
            URL::forceScheme('https');
        }
        
        // Alternative: Always force HTTPS on Vercel
        // if (isset($_SERVER['VERCEL'])) {
        //     URL::forceScheme('https');
        // }

        $this->configureFormRateLimiting();
    }

    /**
     * Rate limit for the public form endpoints (throttle:forms), counted per
     * form and per visitor IP. Each form gets its own count, so a visitor who
     * hits the limit on one form can still use the others.
     */
    private function configureFormRateLimiting(): void
    {
        RateLimiter::for('forms', function (Request $request) {
            $key = ($request->route()?->getName() ?? $request->path()).'|'.$request->ip();

            $tooMany = function (Request $request, array $headers) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => self::FORM_LIMIT_MESSAGE,
                    ], 429, $headers);
                }

                return redirect()->back()
                    ->withHeaders($headers)
                    ->withInput($request->except('_token'))
                    ->with('error', self::FORM_LIMIT_MESSAGE);
            };

            return [
                Limit::perMinute(self::FORM_LIMIT_PER_MINUTE)->by('minute|'.$key)->response($tooMany),
                Limit::perHour(self::FORM_LIMIT_PER_HOUR)->by('hour|'.$key)->response($tooMany),
            ];
        });
    }
}
