<?php

use Cloudinary\Cloudinary;

it('builds image URLs from CLOUDINARY_URL', function () {
    config(['cloudinary.cloud_url' => 'cloudinary://key:secret@demo']);
    app()->forgetInstance(Cloudinary::class);

    $url = cloudinary()->image('jess')->addTransformation('c_fill,w_640,h_1000,f_auto,q_auto')->toUrl();

    expect((string) $url)->toStartWith('https://res.cloudinary.com/demo/image/upload/c_fill,w_640,h_1000,f_auto,q_auto/jess');
});

it('renders the home page athlete images through Cloudinary', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('https://res.cloudinary.com/demo/image/upload/c_fill,w_320,h_500,f_auto,q_auto/jess', false);
});
