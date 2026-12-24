<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    config(['services.recaptcha.secret_key' => 'secret']);
    Http::fake([
        'www.google.com/recaptcha/*' => Http::response(['success' => true, 'score' => 0.9]),
    ]);
});

function membershipInquiry(): array
{
    return [
        'name' => 'Sam Example',
        'email' => 'sam@example.com',
        'phone' => '0400 000 000',
        'membership_level' => 'Unlimited',
    ];
}

function contactForm(): array
{
    return [
        'first_name' => 'Sam',
        'last_name' => 'Example',
        'email' => 'sam@example.com',
        'phone' => '0400 000 000',
        'recaptcha_token' => 'token',
    ];
}

function maintenanceForm(): array
{
    return [
        'name' => 'Sam Example',
        'email' => 'sam@example.com',
        'query_type' => 'general',
    ];
}

it('limits membership inquiries per minute', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->postJson('/membership-inquiry', membershipInquiry())
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    $this->postJson('/membership-inquiry', membershipInquiry())
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', AppServiceProvider::FORM_LIMIT_MESSAGE);

    Mail::assertSentCount(AppServiceProvider::FORM_LIMIT_PER_MINUTE);
});

it('counts rejected submissions towards the limit', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->postJson('/membership-inquiry', [])->assertStatus(422);
    }

    $this->postJson('/membership-inquiry', membershipInquiry())->assertStatus(429);
    Mail::assertNothingSent();
});

it('lets the limit reset after a minute', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->postJson('/membership-inquiry', membershipInquiry())->assertOk();
    }
    $this->postJson('/membership-inquiry', membershipInquiry())->assertStatus(429);

    $this->travel(61)->seconds();

    $this->postJson('/membership-inquiry', membershipInquiry())->assertOk();
});

it('limits membership inquiries per hour', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_HOUR; $i++) {
        if ($i > 0 && $i % AppServiceProvider::FORM_LIMIT_PER_MINUTE === 0) {
            $this->travel(61)->seconds();
        }
        $this->postJson('/membership-inquiry', membershipInquiry())->assertOk();
    }

    $this->travel(61)->seconds();

    $this->postJson('/membership-inquiry', membershipInquiry())->assertStatus(429);
});

it('counts each visitor separately', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])
            ->postJson('/membership-inquiry', membershipInquiry())->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])
        ->postJson('/membership-inquiry', membershipInquiry())->assertStatus(429);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.2'])
        ->postJson('/membership-inquiry', membershipInquiry())->assertOk();
});

it('counts each form separately', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->postJson('/membership-inquiry', membershipInquiry())->assertOk();
    }
    $this->postJson('/membership-inquiry', membershipInquiry())->assertStatus(429);

    $this->postJson('/contact-submit', contactForm())
        ->assertOk()
        ->assertJsonPath('success', true);
});

it('limits the contact form', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->postJson('/contact-submit', contactForm())->assertOk();
    }

    $this->postJson('/contact-submit', contactForm())
        ->assertStatus(429)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', AppServiceProvider::FORM_LIMIT_MESSAGE);

    // reCAPTCHA is not called once the visitor is over the limit.
    Http::assertSentCount(AppServiceProvider::FORM_LIMIT_PER_MINUTE);
});

it('limits the maintenance contact form and explains why on the page', function () {
    for ($i = 0; $i < AppServiceProvider::FORM_LIMIT_PER_MINUTE; $i++) {
        $this->from('/maintenance')->post('/maintenance/contact', maintenanceForm())
            ->assertRedirect('/maintenance')
            ->assertSessionHas('success');
    }

    $this->from('/maintenance')->post('/maintenance/contact', maintenanceForm())
        ->assertRedirect('/maintenance')
        ->assertSessionHas('error', AppServiceProvider::FORM_LIMIT_MESSAGE);

    Mail::assertSentCount(AppServiceProvider::FORM_LIMIT_PER_MINUTE);
});
