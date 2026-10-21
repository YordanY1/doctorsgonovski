<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use Tests\TestCase;

class ContactFormMailTest extends TestCase
{
    /**
     * @param  array<string, string>  $overrides
     * @return array{fullName: string, emailAddress: string, subject: string, message: string}
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'fullName' => 'Мария Иванова',
            'emailAddress' => 'maria@example.com',
            'subject' => 'Въпрос за кардиологичен преглед',
            'message' => "Здравейте,\nкога има свободни часове?",
        ], $overrides);
    }

    public function test_mail_has_the_expected_subject_and_renders_submitted_data(): void
    {
        $mailable = new ContactFormMail($this->payload());

        $mailable->assertHasSubject('Ново съобщение от контактната форма');
        $mailable->assertSeeInHtml('Мария Иванова');
        $mailable->assertSeeInHtml('mailto:maria@example.com', false);
        $mailable->assertSeeInHtml('Въпрос за кардиологичен преглед');
        $mailable->assertSeeInHtml('Здравейте,<br />'."\n".'кога има свободни часове?', false);
    }

    public function test_mail_escapes_html_submitted_through_the_public_form(): void
    {
        $mailable = new ContactFormMail($this->payload([
            'fullName' => '<b>Name</b>',
            'subject' => '<img src=x onerror=alert(1)>',
            'message' => '<script>alert("xss")</script> message body',
        ]));

        $mailable->assertDontSeeInHtml('<script>alert("xss")</script>', false);
        $mailable->assertDontSeeInHtml('<img src=x onerror=alert(1)>', false);
        $mailable->assertDontSeeInHtml('<b>Name</b>', false);
        $mailable->assertSeeInHtml('&lt;script&gt;', false);
    }
}
