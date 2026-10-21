<?php

namespace Tests\Feature;

use App\Livewire\Pages\Contact;
use App\Mail\ContactFormMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    private const RECIPIENT = 'kristijangonovski@gmail.com';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_contact_page_contains_the_contact_form_component(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSeeLivewire(Contact::class)
            ->assertSee('wire:submit.prevent="send"', false)
            ->assertSee('wire:model="emailAddress"', false);
    }

    public function test_empty_submission_fails_validation_on_every_field(): void
    {
        Livewire::test(Contact::class)
            ->call('send')
            ->assertHasErrors([
                'fullName' => 'required',
                'emailAddress' => 'required',
                'subject' => 'required',
                'message' => 'required',
            ])
            ->assertSet('success', false)
            ->assertNotDispatched('contact-submitted');

        Mail::assertNothingSent();
    }

    public function test_invalid_input_fails_validation(): void
    {
        Livewire::test(Contact::class)
            ->set('fullName', Str::repeat('a', 256))
            ->set('emailAddress', 'not-an-email')
            ->set('subject', Str::repeat('b', 256))
            ->set('message', 'too short')
            ->call('send')
            ->assertHasErrors([
                'fullName' => 'max',
                'emailAddress' => 'email',
                'subject' => 'max',
                'message' => 'min',
            ])
            ->assertSet('success', false);

        Mail::assertNothingSent();
    }

    public function test_validation_errors_are_rendered_next_to_the_fields(): void
    {
        Livewire::test(Contact::class)
            ->set('emailAddress', 'not-an-email')
            ->call('send')
            ->assertSee(__('validation.email', ['attribute' => 'email address']))
            ->assertSee(__('validation.required', ['attribute' => 'full name']));
    }

    public function test_valid_submission_sends_mail_resets_fields_and_shows_success(): void
    {
        Livewire::test(Contact::class)
            ->set('fullName', 'Иван Петров')
            ->set('emailAddress', 'ivan@example.com')
            ->set('subject', 'Записване на час')
            ->set('message', 'Бих искал да запиша час за преглед следващата седмица.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('fullName', null)
            ->assertSet('emailAddress', null)
            ->assertSet('subject', null)
            ->assertSet('message', null)
            ->assertSet('success', true)
            ->assertDispatched('contact-submitted')
            ->assertSee('Съобщението е изпратено успешно');

        Mail::assertSentCount(1);
        Mail::assertSent(ContactFormMail::class, function (ContactFormMail $mail): bool {
            return $mail->hasTo(self::RECIPIENT)
                && $mail->data === [
                    'fullName' => 'Иван Петров',
                    'emailAddress' => 'ivan@example.com',
                    'subject' => 'Записване на час',
                    'message' => 'Бих искал да запиша час за преглед следващата седмица.',
                ];
        });
    }
}
