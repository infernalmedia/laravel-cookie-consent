<?php
//phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace Infernalmedia\CookieConsent\Tests;

use Illuminate\Support\Facades\Route;
use Infernalmedia\CookieConsent\CookieConsentMiddleware;

class CookieConsentMiddlewareTest extends TestCase
{
    private const HTML_PAGE = '<html><head><title>t</title></head><body><p>Hello</p></body></html>';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(CookieConsentMiddleware::class)->group(function () {
            Route::get('html-page', fn () => response(self::HTML_PAGE));
            Route::get('no-head-tag', fn () => response('<html><body><p>Hello</p></body></html>'));
            Route::get('no-body-tag', fn () => response('plain text'));
            Route::get('json-endpoint', fn () => response()->json(['ok' => true]));
            Route::get('redirect-me', fn () => redirect('html-page'));
            Route::get('cookie-policy', fn () => response(self::HTML_PAGE));
            Route::get('docs/api/spec', fn () => response(self::HTML_PAGE));
            Route::get('missing-page', fn () => response(self::HTML_PAGE, 404));
        });
    }

    public function test_it_injects_the_index_view_before_the_closing_body_tag(): void
    {
        $content = $this->get('html-page')->getContent();

        $this->assertStringContainsString('js-lcc-modal-alert', $content);
        $this->assertStringContainsString('vendor/cookie-consent/js/cookie-consent.js', $content);
        $this->assertLessThan(
            strripos($content, '</body>'),
            strpos($content, 'js-lcc-modal-alert'),
        );
    }

    public function test_it_injects_the_head_view_before_the_closing_head_tag(): void
    {
        $content = $this->get('html-page')->getContent();

        $this->assertStringContainsString('vendor/cookie-consent/css/cookie-consent.css', $content);
        $this->assertLessThan(
            strripos($content, '</head>'),
            strpos($content, 'vendor/cookie-consent/css/cookie-consent.css'),
        );
    }

    public function test_it_passes_the_config_to_javascript_through_data_attributes(): void
    {
        config()->set('cookie-consent.cookie_key', '__custom_consent');
        config()->set('cookie-consent.gtm_event', 'custom_event');

        $content = $this->get('html-page')->getContent();

        $this->assertStringContainsString('data-cookie-key="__custom_consent"', $content);
        $this->assertStringContainsString('data-gtm-event="custom_event"', $content);
    }

    public function test_it_leaves_json_responses_untouched(): void
    {
        $response = $this->get('json-endpoint');

        $response->assertExactJson(['ok' => true]);
        $this->assertStringNotContainsString('lcc-modal', $response->getContent());
    }

    public function test_it_leaves_redirect_responses_untouched(): void
    {
        $response = $this->get('redirect-me');

        $response->assertRedirect('html-page');
        $this->assertStringNotContainsString('lcc-modal', $response->getContent());
    }

    public function test_it_leaves_responses_without_a_body_tag_untouched(): void
    {
        $response = $this->get('no-body-tag');

        $this->assertSame('plain text', $response->getContent());
    }

    public function test_it_skips_ignored_paths(): void
    {
        config()->set('cookie-consent.ignored_paths', ['/cookie-policy']);

        $content = $this->get('cookie-policy')->getContent();

        $this->assertSame(self::HTML_PAGE, $content);
    }

    public function test_it_skips_the_head_view_when_the_response_has_no_head_tag(): void
    {
        $content = $this->get('no-head-tag')->getContent();

        $this->assertStringNotContainsString('vendor/cookie-consent/css/cookie-consent.css', $content);
        $this->assertStringContainsString('js-lcc-modal-alert', $content);
    }

    public function test_it_skips_ignored_paths_with_wildcards(): void
    {
        config()->set('cookie-consent.ignored_paths', ['/docs/api*']);

        $content = $this->get('docs/api/spec')->getContent();

        $this->assertSame(self::HTML_PAGE, $content);
    }

    public function test_it_injects_into_error_responses_by_default(): void
    {
        $content = $this->get('missing-page')->getContent();

        $this->assertStringContainsString('js-lcc-modal-alert', $content);
    }

    public function test_it_skips_error_responses_when_configured(): void
    {
        config()->set('cookie-consent.skip_on_error_responses', true);

        $content = $this->get('missing-page')->getContent();

        $this->assertSame(self::HTML_PAGE, $content);
    }

    public function test_it_exposes_session_domain_and_cookie_secure_to_javascript(): void
    {
        config()->set('session.domain', 'example.com');
        config()->set('cookie-consent.cookie_secure', true);

        $content = $this->get('html-page')->getContent();

        $this->assertStringContainsString('data-session-domain="example.com"', $content);
        $this->assertStringContainsString('data-cookie-secure="1"', $content);
    }
}
