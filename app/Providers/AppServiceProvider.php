<?php

namespace App\Providers;

use Cloudinary\Cloudinary;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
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
    }
}