<?php

namespace Tests\Feature;

use App\Livewire\Pages\Contact;
use App\Mail\ContactFormMail;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private const RECIPIENT = 'g.kristijan@yahoo.com';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        RateLimiter::clear('contact-form:127.0.0.1');
    }

    public function test_contact_page_contains_the_contact_form_component(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSeeLivewire(Contact::class)
            ->assertSee('wire:submit.prevent="send"', false)
            ->assertSee('wire:model="phone"', false)
            ->assertSee('wire:model="doctor"', false)
            ->assertSee('Д-р Иванка Кулевска-Гоновска — Кардиология');
    }

    public function test_empty_submission_fails_validation_with_bulgarian_messages(): void
    {
        Livewire::test(Contact::class)
            ->call('send')
            ->assertHasErrors([
                'fullName' => 'required',
                'phone' => 'required',
                'message' => 'required',
            ])
            ->assertHasNoErrors(['emailAddress', 'doctor'])
            ->assertSee('Моля, въведете телефон, на който да ви се обадим.')
            ->assertSet('success', false)
            ->assertNotDispatched('contact-submitted');

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();
    }

    public function test_invalid_input_fails_validation(): void
    {
        Livewire::test(Contact::class)
            ->set('fullName', Str::repeat('a', 192))
            ->set('phone', 'обадете се')
            ->set('emailAddress', 'not-an-email')
            ->set('doctor', 'dr-house')
            ->set('message', 'too short')
            ->call('send')
            ->assertHasErrors([
                'fullName' => 'max',
                'phone' => 'regex',
                'emailAddress' => 'email',
                'doctor' => 'in',
                'message' => 'min',
            ])
            ->assertSee('Моля, въведете валиден имейл адрес.')
            ->assertSet('success', false);

        Mail::assertNothingSent();
    }

    public function test_valid_submission_is_saved_mailed_with_reply_to_and_resets_the_form(): void
    {
        Livewire::test(Contact::class)
            ->set('fullName', 'Иван Петров')
            ->set('phone', '+359 888 123 456')
            ->set('emailAddress', 'ivan@example.com')
            ->set('doctor', 'kulevska-gonovska')
            ->set('message', 'Бих искал да запиша час за преглед следващата седмица.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('fullName', null)
            ->assertSet('phone', null)
            ->assertSet('emailAddress', null)
            ->assertSet('message', null)
            ->assertSet('success', true)
            ->assertDispatched('contact-submitted')
            ->assertSee('Съобщението е изпратено успешно');

        $contactMessage = ContactMessage::query()->sole();

        $this->assertSame('Иван Петров', $contactMessage->name);
        $this->assertSame('+359 888 123 456', $contactMessage->phone);
        $this->assertSame('kulevska-gonovska', $contactMessage->doctor);
        $this->assertNull($contactMessage->handled_at);

        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail) use ($contactMessage): bool {
            $mail->build();

            return $mail->hasTo(self::RECIPIENT)
                && $mail->hasReplyTo('ivan@example.com', 'Иван Петров')
                && $mail->contactMessage->is($contactMessage);
        });
    }

    public function test_the_email_is_optional(): void
    {
        Livewire::test(Contact::class)
            ->set('fullName', 'Мария Иванова')
            ->set('phone', '0888123456')
            ->set('message', 'Моля, обадете ми се за час при кардиолог.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('success', true);

        $this->assertNull(ContactMessage::query()->sole()->email);
        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail): bool {
            $mail->build();

            return $mail->replyTo === [];
        });
    }

    public function test_the_doctor_is_preselected_from_the_booking_window_link(): void
    {
        $this->get(route('contact', ['lekar' => 'gonovski']))
            ->assertOk()
            ->assertSee('<option value="gonovski" selected', false);

        Livewire::withQueryParams(['lekar' => 'gonovski'])
            ->test(Contact::class)
            ->assertSet('doctor', 'gonovski');
    }

    public function test_a_filled_honeypot_looks_successful_but_saves_and_sends_nothing(): void
    {
        Livewire::test(Contact::class)
            ->set('fullName', 'Spam Bot')
            ->set('phone', '0888123456')
            ->set('message', 'Buy cheap pills at example.com right now!')
            ->set('website', 'https://spam.example')
            ->call('send')
            ->assertSet('success', true);

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();
    }

    public function test_repeated_submissions_are_rate_limited(): void
    {
        $component = Livewire::test(Contact::class);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $component->set('fullName', 'Иван Петров')
                ->set('phone', '0888123456')
                ->set('message', "Запитване номер {$attempt} за свободен час.")
                ->call('send')
                ->assertHasNoErrors();
        }

        $component->set('fullName', 'Иван Петров')
            ->set('phone', '0888123456')
            ->set('message', 'Шесто запитване за свободен час.')
            ->call('send')
            ->assertHasErrors(['message'])
            ->assertSee('Изпратихте няколко съобщения за кратко време.');

        $this->assertSame(5, ContactMessage::query()->count());
    }

    public function test_the_inquiry_is_kept_even_when_the_mail_cannot_be_sent(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP is down'));

        Livewire::test(Contact::class)
            ->set('fullName', 'Иван Петров')
            ->set('phone', '0888123456')
            ->set('message', 'Бих искал да запиша час за преглед.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('success', true);

        $this->assertSame(1, ContactMessage::query()->count());
    }
}
