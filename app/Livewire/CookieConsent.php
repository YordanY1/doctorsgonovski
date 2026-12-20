<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

class CookieConsent extends Component
{
    public const ACCEPTED_COOKIE = 'cookie_consent_accepted';

    /** Remembers "Отказвам" so the banner does not come back on every page. */
    public const DECLINED_COOKIE = 'cookie_consent_declined';

    private const ACCEPTED_MINUTES = 60 * 24 * 30;

    private const DECLINED_MINUTES = 60 * 24 * 180;

    public bool $show = true;

    public function mount(): void
    {
        $this->show = ! request()->cookie(self::ACCEPTED_COOKIE) && ! request()->cookie(self::DECLINED_COOKIE);
    }

    public function accept(): void
    {
        cookie()->queue(cookie(self::ACCEPTED_COOKIE, true, self::ACCEPTED_MINUTES));

        if (request()->cookie(self::DECLINED_COOKIE)) {
            cookie()->queue(cookie()->forget(self::DECLINED_COOKIE));
        }
        $this->show = false;

        $this->dispatch('cookie-consent-granted');
    }

    public function decline(): void
    {
        $hadAccepted = (bool) request()->cookie(self::ACCEPTED_COOKIE);

        cookie()->queue(cookie(self::DECLINED_COOKIE, true, self::DECLINED_MINUTES));
        $this->show = false;

        if ($hadAccepted) {
            cookie()->queue(cookie()->forget(self::ACCEPTED_COOKIE));
            $this->dispatch('cookie-consent-revoked');
        }
    }

    /**
     * "Бисквитки" in the footer: the choice can be changed as easily as it was made.
     */
    #[On('open-cookie-consent')]
    public function reopen(): void
    {
        $this->show = true;
    }

    public function render()
    {
        return view('livewire.cookie-consent');
    }
}
