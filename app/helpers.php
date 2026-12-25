<?php

use Cloudinary\Cloudinary;

if (! function_exists('cloudinary')) {
    /**
     * The Cloudinary SDK client, configured from CLOUDINARY_URL.
     *
     * Replaces the helper from cloudinary-labs/cloudinary-laravel, which does
     * not support Laravel 13. The site only uses it to build image and video
     * URLs, which the plain SDK does on its own.
     */
    function cloudinary(): Cloudinary
    {
        return app(Cloudinary::class);
    }
}
