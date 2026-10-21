<?php

namespace Tests\Concerns;

use App\Models\User;
use Filament\Facades\Filament;

/**
 * Helpers for the Filament "admin" panel. Access is granted only to the e-mail allow-list in
 * App\Models\User::canAccessPanel(), so admin users must be created with one of those addresses.
 */
trait InteractsWithAdminPanel
{
    /**
     * Mirrors App\Models\User::PANEL_ADMINS.
     *
     * @var list<string>
     */
    protected const ALLOW_LISTED_ADMIN_EMAILS = [
        'rumenk98@gmail.com',
        'g.kristijan@yahoo.com',
    ];

    protected function useAdminPanel(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function createPanelAdmin(string $email = self::ALLOW_LISTED_ADMIN_EMAILS[0]): User
    {
        return User::factory()->create(['email' => $email]);
    }

    protected function createUserOutsideAllowList(): User
    {
        return User::factory()->create(['email' => 'intruder@example.com']);
    }

    protected function actingAsPanelAdmin(): User
    {
        $admin = $this->createPanelAdmin();

        $this->actingAs($admin);
        $this->useAdminPanel();

        return $admin;
    }
}
