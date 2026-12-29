<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_admin_pages_send_security_headers(): void
    {
        foreach (['/', '/admin/login', '/up'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                // Local http: no HSTS.
                ->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_hsts_only_on_https_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('https://localhost/up')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/up')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }
}
