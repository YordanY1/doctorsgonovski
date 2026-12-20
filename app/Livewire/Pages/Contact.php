<?php

namespace App\Livewire\Pages;

use App\Mail\ContactFormMail;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

class Contact extends Component
{
    private const MAX_ATTEMPTS = 5;

    private const ATTEMPT_WINDOW_SECONDS = 600;

    public ?string $fullName = null;

    public ?string $phone = null;

    public ?string $emailAddress = null;

    /** Pre-selected from the "Запази час" window through ?lekar=… */
    #[Url(as: 'lekar', except: '')]
    public ?string $doctor = '';

    public ?string $message = null;

    /** Honeypot: hidden from people, filled in by spam bots. */
    public ?string $website = null;

    public bool $success = false;

    public function send(): void
    {
        $this->validate();

        if (filled($this->website)) {
            $this->finish();

            return;
        }

        $throttleKey = 'contact-form:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $this->addError('message', 'Изпратихте няколко съобщения за кратко време. Моля, опитайте отново след малко или ни се обадете.');

            return;
        }

        RateLimiter::hit($throttleKey, self::ATTEMPT_WINDOW_SECONDS);

        $contactMessage = ContactMessage::query()->create([
            'name' => trim((string) $this->fullName),
            'phone' => trim((string) $this->phone),
            'email' => filled($this->emailAddress) ? trim($this->emailAddress) : null,
            'doctor' => filled($this->doctor) ? $this->doctor : null,
            'message' => trim((string) $this->message),
        ]);

        try {
            Mail::to(config('clinic.contact_email'))->send(new ContactFormMail($contactMessage));
        } catch (Throwable $exception) {
            Log::error("Contact form e-mail #{$contactMessage->id} could not be sent: ".$exception->getMessage());
        }

        $this->finish();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'fullName' => ['required', 'string', 'max:191'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9][0-9\s\-\/().]{5,}$/'],
            'emailAddress' => ['nullable', 'email', 'max:191'],
            'doctor' => ['nullable', Rule::in(array_keys(config('clinic.doctors')))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'fullName.required' => 'Моля, въведете вашето име.',
            'fullName.max' => 'Името е твърде дълго.',
            'phone.required' => 'Моля, въведете телефон, на който да ви се обадим.',
            'phone.regex' => 'Моля, въведете валиден телефонен номер.',
            'phone.max' => 'Моля, въведете валиден телефонен номер.',
            'emailAddress.email' => 'Моля, въведете валиден имейл адрес.',
            'emailAddress.max' => 'Имейл адресът е твърде дълъг.',
            'doctor.in' => 'Моля, изберете лекар от списъка.',
            'message.required' => 'Моля, напишете как можем да ви помогнем.',
            'message.min' => 'Съобщението трябва да е поне 10 знака.',
            'message.max' => 'Съобщението е твърде дълго (до 5000 знака).',
        ];
    }

    private function finish(): void
    {
        $this->reset(['fullName', 'phone', 'emailAddress', 'message', 'website']);
        $this->success = true;

        $this->dispatch('contact-submitted');
    }

    public function render()
    {
        return view('livewire.pages.contact', [
            'doctors' => config('clinic.doctors'),
        ])->layout('layouts.app', [
            'metaTitle' => 'Свържете се с нас | Медицински кабинет Гоновски',
            'metaDescription' => 'Контакт с медицинския кабинет на д-р Кристиян Гоновски и д-р Иванка Кулевска-Гоновска. Свържете се с нас за записване на час или въпроси относно здравето ви.',
            'metaKeywords' => 'контакти, медицински кабинет, лекари Пловдив, кардиолог, ортопед, записване на час, доктор Гоновски, доктор Кулевска',
            'metaAuthor' => 'Doctors Gonovski - Пловдив',
        ]);
    }
}
