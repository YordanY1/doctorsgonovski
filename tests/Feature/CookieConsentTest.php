<?php

namespace Tests\Feature;

use App\Livewire\CookieConsent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use Tests\TestCase;

class CookieConsentTest extends TestCase
{
    use RefreshDatabase;

    private const CONSENT_COOKIE = 'cookie_consent_accepted';

    private const BANNER_TEXT = 'Използваме бисквитки';

    public function test_banner_is_shown_to_a_first_time_visitor(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeLivewire(CookieConsent::class)
            ->assertSee(self::BANNER_TEXT)
            ->assertSee('wire:click="accept"', false)
            ->assertSee('wire:click="decline"', false);
    }

    public function test_banner_is_hidden_for_a_visitor_who_already_accepted(): void
    {
        $this->withCookie(self::CONSENT_COOKIE, '1')
            ->get('/')
            ->assertOk()
            ->assertSeeLivewire(CookieConsent::class)
            ->assertDontSee(self::BANNER_TEXT);
    }

    public function test_component_reads_the_consent_cookie_on_mount(): void
    {
        Livewire::test(CookieConsent::class)->assertSet('show', true);

        Livewire::withCookie(self::CONSENT_COOKIE, '1')
            ->test(CookieConsent::class)
            ->assertSet('show', false)
            ->assertDontSee(self::BANNER_TEXT);
    }

    public function test_accepting_queues_a_thirty_day_consent_cookie_and_hides_the_banner(): void
    {
        Livewire::test(CookieConsent::class)
            ->assertSee(self::BANNER_TEXT)
            ->call('accept')
            ->assertSet('show', false)
            ->assertDispatched('cookie-consent-granted')
            ->assertDontSee(self::BANNER_TEXT);

        $this->assertTrue(Cookie::hasQueued(self::CONSENT_COOKIE), 'The consent cookie was not queued.');

        $cookie = Cookie::queued(self::CONSENT_COOKIE);

        $this->assertSame('1', $cookie->getValue());
        $this->assertEqualsWithDelta(now()->addDays(30)->getTimestamp(), $cookie->getExpiresTime(), 5);
    }

    public function test_declining_hides_the_banner_without_granting_consent(): void
    {
        Livewire::test(CookieConsent::class)
            ->call('decline')
            ->assertSet('show', false)
            ->assertNotDispatched('cookie-consent-granted')
            ->assertDontSee(self::BANNER_TEXT);

        $this->assertFalse(Cookie::hasQueued(self::CONSENT_COOKIE));
    }

    public function test_declining_is_remembered_so_the_banner_does_not_return(): void
    {
        Livewire::test(CookieConsent::class)->call('decline');

        $this->assertTrue(Cookie::hasQueued('cookie_consent_declined'));
        $this->assertEqualsWithDelta(now()->addDays(180)->getTimestamp(), Cookie::queued('cookie_consent_declined')->getExpiresTime(), 5);

        $this->withCookie('cookie_consent_declined', '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee(self::BANNER_TEXT);
    }

    public function test_the_footer_link_reopens_the_banner_and_declining_then_revokes_consent(): void
    {
        $this->get('/')->assertSee("Livewire.dispatch('open-cookie-consent')", false);

        Livewire::withCookie(self::CONSENT_COOKIE, '1')
            ->test(CookieConsent::class)
            ->assertSet('show', false)
            ->dispatch('open-cookie-consent')
            ->assertSet('show', true)
            ->assertSee(self::BANNER_TEXT)
            ->call('decline')
            ->assertDispatched('cookie-consent-revoked');

        $this->assertLessThan(time(), Cookie::queued(self::CONSENT_COOKIE)->getExpiresTime());
    }

    public function test_no_tracking_scripts_are_rendered_without_configured_ids(): void
    {
        config([
            'services.google.analytics_id' => null,
            'services.google.ads_id' => null,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('googletagmanager.com/gtag/js', false)
            ->assertDontSee('window.__tracking', false);
    }

    public function test_tracking_defaults_to_denied_consent_for_a_new_visitor(): void
    {
        $this->configureTracking();

        $this->get('/')
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123456', false)
            ->assertSee("analytics_storage: 'denied'", false)
            ->assertSee("ad_storage: 'denied'", false)
            ->assertSee('gtag(\'config\', "G-TEST123456");', false)
            ->assertSee('gtag(\'config\', "AW-987654321");', false)
            ->assertSee('form: "form-label-xyz"', false);
    }

    public function test_tracking_defaults_to_granted_consent_after_acceptance(): void
    {
        $this->configureTracking();

        $this->withCookie(self::CONSENT_COOKIE, '1')
            ->get('/')
            ->assertOk()
            ->assertSee("analytics_storage: 'granted'", false)
            ->assertSee("ad_storage: 'granted'", false)
            ->assertDontSee("analytics_storage: 'denied'", false);
    }

    private function configureTracking(): void
    {
        config([
            'services.google.analytics_id' => 'G-TEST123456',
            'services.google.ads_id' => 'AW-987654321',
            'services.google.ads_call_label' => 'call-label-abc',
            'services.google.ads_form_label' => 'form-label-xyz',
            'services.google.ads_book_label' => null,
        ]);
    }
}
