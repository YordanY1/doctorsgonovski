<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException;
use Tests\TestCase;

/**
 * Livewire::test() bypasses the HTTP middleware stack. These tests replay what the browser does —
 * take the snapshot rendered into the page and POST it to the Livewire update endpoint — so the update
 * route, snapshot checksum, session/cookie middleware and response payload are covered end-to-end.
 */
class LivewireUpdateEndpointTest extends TestCase
{
    public function test_cookie_consent_accept_sets_the_cookie_through_the_full_middleware_stack(): void
    {
        [$updateUri, $snapshot] = $this->renderedComponent('/', 'cookie-consent');

        $response = $this->callLivewire($updateUri, $snapshot, calls: [
            ['path' => '', 'method' => 'accept', 'params' => []],
        ]);

        $response->assertOk()->assertCookie('cookie_consent_accepted', '1');

        $component = $response->json('components.0');
        $updatedSnapshot = json_decode($component['snapshot'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertFalse($updatedSnapshot['data']['show']);
        $this->assertContains('cookie-consent-granted', array_column($component['effects']['dispatches'] ?? [], 'name'));

        $this->withCookie('cookie_consent_accepted', '1')
            ->get('/')
            ->assertDontSee('Използваме бисквитки');
    }

    public function test_contact_form_submission_sends_mail_through_the_update_endpoint(): void
    {
        Mail::fake();

        [$updateUri, $snapshot] = $this->renderedComponent('/contact', 'pages.contact');

        $response = $this->callLivewire($updateUri, $snapshot, updates: [
            'fullName' => 'Петър Георгиев',
            'emailAddress' => 'petar@example.com',
            'subject' => 'Консултация',
            'message' => 'Искам консултация с ортопед за болка в коляното.',
        ], calls: [
            ['path' => '', 'method' => 'send', 'params' => []],
        ]);

        $response->assertOk();

        $component = $response->json('components.0');
        $updatedSnapshot = json_decode($component['snapshot'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertTrue($updatedSnapshot['data']['success']);
        $this->assertNull($updatedSnapshot['data']['fullName']);
        $this->assertStringContainsString('Съобщението е изпратено успешно', $component['effects']['html']);
        $this->assertContains('contact-submitted', array_column($component['effects']['dispatches'] ?? [], 'name'));

        Mail::assertSent(
            ContactFormMail::class,
            fn (ContactFormMail $mail): bool => $mail->hasTo('kristijangonovski@gmail.com')
                && $mail->data['emailAddress'] === 'petar@example.com',
        );
    }

    public function test_contact_form_validation_errors_are_returned_by_the_update_endpoint(): void
    {
        Mail::fake();

        [$updateUri, $snapshot] = $this->renderedComponent('/contact', 'pages.contact');

        $response = $this->callLivewire($updateUri, $snapshot, updates: [
            'emailAddress' => 'not-an-email',
        ], calls: [
            ['path' => '', 'method' => 'send', 'params' => []],
        ]);

        $response->assertOk();

        $updatedSnapshot = json_decode($response->json('components.0.snapshot'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertEqualsCanonicalizing(
            ['fullName', 'emailAddress', 'subject', 'message'],
            array_keys($updatedSnapshot['memo']['errors']),
        );
        $this->assertFalse($updatedSnapshot['data']['success']);

        Mail::assertNothingSent();
    }

    public function test_tampered_snapshot_is_rejected(): void
    {
        [$updateUri, $snapshot] = $this->renderedComponent('/contact', 'pages.contact');

        $decoded = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
        $decoded['data']['success'] = true;

        $response = $this->callLivewire($updateUri, json_encode($decoded, JSON_THROW_ON_ERROR));

        $this->assertGreaterThanOrEqual(400, $response->getStatusCode());
        $this->assertInstanceOf(CorruptComponentPayloadException::class, $response->exception);
    }

    /**
     * @return array{0: string, 1: string} The update endpoint path and the component's raw snapshot JSON.
     */
    private function renderedComponent(string $uri, string $componentName): array
    {
        $html = (string) $this->get($uri)->assertOk()->getContent();

        $this->assertSame(1, preg_match('#data-update-uri="([^"]+)"#', $html, $uriMatch), 'Livewire update URI not rendered.');

        preg_match_all('#wire:snapshot="([^"]+)"#', $html, $snapshotMatches);

        foreach ($snapshotMatches[1] as $encodedSnapshot) {
            $snapshot = html_entity_decode($encodedSnapshot, ENT_QUOTES | ENT_HTML5);

            if ((json_decode($snapshot, true)['memo']['name'] ?? null) === $componentName) {
                return [parse_url(html_entity_decode($uriMatch[1]), PHP_URL_PATH), $snapshot];
            }
        }

        $this->fail("Component [{$componentName}] was not rendered on [{$uri}].");
    }

    /**
     * @param  array<string, mixed>  $updates
     * @param  list<array{path: string, method: string, params: list<mixed>}>  $calls
     */
    private function callLivewire(string $updateUri, string $snapshot, array $updates = [], array $calls = []): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => 'true'])->postJson($updateUri, [
            '_token' => csrf_token(),
            'components' => [
                [
                    'snapshot' => $snapshot,
                    'updates' => (object) $updates,
                    'calls' => $calls,
                ],
            ],
        ]);
    }
}
