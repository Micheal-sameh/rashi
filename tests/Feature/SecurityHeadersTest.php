<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_responses_carry_baseline_headers_and_csp(): void
    {
        $response = $this->get(route('loginPage'));

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
    }

    public function test_error_pages_allow_tailwind_cdn_eval_only_there(): void
    {
        $csp = $this->get('/definitely-missing-page')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("'unsafe-eval'", $csp);
    }

    public function test_csp_can_be_switched_to_report_only(): void
    {
        config(['security.csp_mode' => 'report-only']);

        $response = $this->get(route('loginPage'));

        $this->assertNull($response->headers->get('Content-Security-Policy'));
        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_hsts_only_on_https(): void
    {
        $this->call('GET', 'http://localhost/auth/login', [], [], [], ['HTTPS' => 'off'])->assertHeaderMissing('Strict-Transport-Security');
        $this->call('GET', route('loginPage'), [], [], [], ['HTTPS' => 'on'])->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_pinned_assets_have_integrity_hashes(): void
    {
        $html = $this->get(route('password.request'))->getContent();

        preg_match_all('#<(?:script|link)\b[^>]*https://(?:cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com)[^>]*>#', $html, $m);

        $this->assertNotEmpty($m[0]);
        foreach ($m[0] as $tag) {
            $this->assertStringContainsString('integrity="sha384-', $tag);
            $this->assertStringContainsString('crossorigin="anonymous"', $tag);
        }
    }
}
