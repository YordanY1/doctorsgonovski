<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFormMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_has_the_expected_subject_and_renders_submitted_data(): void
    {
        $mailable = new ContactFormMail(ContactMessage::factory()->create([
            'name' => 'Мария Иванова',
            'phone' => '+359 888 123 456',
            'email' => 'maria@example.com',
            'doctor' => 'kulevska-gonovska',
            'message' => "Здравейте,\nкога има свободни часове?",
        ]));

        $mailable->assertHasSubject('Запитване от сайта: Мария Иванова → Д-р Иванка Кулевска-Гоновска');
        $mailable->assertHasReplyTo('maria@example.com', 'Мария Иванова');
        $mailable->assertSeeInHtml('Мария Иванова');
        $mailable->assertSeeInHtml('href="tel:+359888123456"', false);
        $mailable->assertSeeInHtml('mailto:maria@example.com', false);
        $mailable->assertSeeInHtml('Д-р Иванка Кулевска-Гоновска');
        $mailable->assertSeeInHtml('Здравейте,<br />'."\n".'кога има свободни часове?', false);
    }

    public function test_mail_without_email_or_doctor_says_so(): void
    {
        $mailable = new ContactFormMail(ContactMessage::factory()->create([
            'name' => 'Иван Петров',
            'email' => null,
            'doctor' => null,
        ]));

        $mailable->assertHasSubject('Запитване от сайта: Иван Петров');
        $mailable->assertSeeInHtml('не е посочен');
        $mailable->assertSeeInHtml('не е избран');
        $mailable->assertDontSeeInHtml('mailto:', false);
    }

    public function test_mail_escapes_html_submitted_through_the_public_form(): void
    {
        $mailable = new ContactFormMail(ContactMessage::factory()->create([
            'name' => '<b>Name</b>',
            'phone' => '<img src=x onerror=alert(1)>',
            'message' => '<script>alert("xss")</script> message body',
        ]));

        $mailable->assertDontSeeInHtml('<script>alert("xss")</script>', false);
        $mailable->assertDontSeeInHtml('<img src=x onerror=alert(1)>', false);
        $mailable->assertDontSeeInHtml('<b>Name</b>', false);
        $mailable->assertSeeInHtml('&lt;script&gt;', false);
    }
}
