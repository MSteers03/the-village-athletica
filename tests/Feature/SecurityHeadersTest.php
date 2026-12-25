<?php

use App\Http\Middleware\StrictTransportSecurity;

it('sends HSTS on HTTPS pages', function () {
    $this->get('https://localhost/')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', StrictTransportSecurity::HEADER_VALUE);
});

it('sends HSTS on HTTPS error pages', function () {
    $this->get('https://localhost/no-such-page')
        ->assertNotFound()
        ->assertHeader('Strict-Transport-Security', StrictTransportSecurity::HEADER_VALUE);
});

it('sends HSTS when HTTPS ends at the Vercel edge', function () {
    $this->get('http://localhost/', ['X-Forwarded-Proto' => 'https'])
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', StrictTransportSecurity::HEADER_VALUE);
});

it('does not send HSTS over plain HTTP', function () {
    $this->get('http://localhost/')
        ->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('asks for at least a year of HTTPS', function () {
    preg_match('/max-age=(\d+)/', StrictTransportSecurity::HEADER_VALUE, $matches);

    expect((int) $matches[1])->toBeGreaterThanOrEqual(31536000);
});
