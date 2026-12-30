<?php

namespace Tests\Feature\Security;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_security_headers_are_added_to_public_responses(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    }

    public function test_hsts_header_is_only_added_for_https_requests_in_production(): void
    {
        $this->get('https://localhost/')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';

        try {
            $this->get('http://localhost/')
                ->assertHeaderMissing('Strict-Transport-Security');

            $this->get('https://localhost/')
                ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_production_boot_forces_https_and_secure_session_cookie(): void
    {
        $this->app['env'] = 'production';
        config(['session.secure' => false, 'session.http_only' => false, 'session.same_site' => 'none']);
        URL::forceScheme('http');

        try {
            (new AppServiceProvider($this->app))->boot();

            $this->assertTrue(config('session.secure'));
            $this->assertTrue(config('session.http_only'));
            $this->assertSame('lax', config('session.same_site'));
            $this->assertStringStartsWith('https://', route('home'));
        } finally {
            $this->app['env'] = 'testing';
            URL::forceScheme('http');
        }
    }
}
