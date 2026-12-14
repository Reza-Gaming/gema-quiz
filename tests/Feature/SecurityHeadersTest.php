<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_login_and_authenticated_pages(): void
    {
        $loginResponse = $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeaderMissing('X-Powered-By');

        $contentSecurityPolicy = $loginResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $contentSecurityPolicy);
        $this->assertStringContainsString("form-action 'self'", $contentSecurityPolicy);
        $this->assertStringContainsString("script-src-attr 'none'", $contentSecurityPolicy);
        $this->assertStringContainsString("style-src-attr 'none'", $contentSecurityPolicy);
        $this->assertStringNotContainsString('unsafe-inline', $contentSecurityPolicy);
        $this->assertStringContainsString("'unsafe-eval'", $contentSecurityPolicy);
        $this->assertStringNotContainsString('cdn.', $loginResponse->getContent());
        preg_match("/nonce-([^' ]+)/", $contentSecurityPolicy, $nonceMatches);
        $this->assertNotEmpty($nonceMatches[1] ?? null);
        $this->assertStringContainsString('nonce="'.$nonceMatches[1].'"', $loginResponse->getContent());

        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-security',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $dashboardResponse = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeaderMissing('X-Powered-By');

        $dashboardCsp = $dashboardResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $dashboardCsp);
    }
}
