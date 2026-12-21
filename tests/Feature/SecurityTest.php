<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

it('sends the browser protection headers on every page', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
        ->assertHeader('Content-Security-Policy-Report-Only')
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('blocks instead of only reporting when the policy is enforced', function () {
    config(['security.csp' => 'enforce']);

    $this->get('/')
        ->assertHeader('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

it('sends no content policy when it is switched off', function () {
    config(['security.csp' => 'off']);

    $this->get('/')
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

it('sends the HTTPS-only header just over HTTPS and only when enabled', function () {
    $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

    config(['security.hsts' => true]);

    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('only lets scripts load from the site itself', function () {
    expect(config('security.policy'))->toContain("script-src 'self'")->toContain("frame-ancestors 'none'");
});

// The policy blocks inline scripts. If one is added to a page, enforcing the policy would silently break that page.
it('has no inline scripts or inline event handlers in any page', function () {
    foreach (File::allFiles(resource_path('views')) as $file) {
        $html = $file->getContents();

        expect(preg_match('/<script(?![^>]*\bsrc=)/i', $html))->toBe(0, $file->getRelativePathname().' has an inline <script>');
        expect(preg_match('/\son[a-z]+\s*=\s*["\']/i', $html))->toBe(0, $file->getRelativePathname().' has an inline event handler');
    }
});
