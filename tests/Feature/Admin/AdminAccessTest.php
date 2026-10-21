<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\SitemapGenerator;
use App\Filament\Resources\PostResource;
use App\Models\Post;
use Database\Factories\PostFactory;
use Filament\Facades\Filament;
use Filament\Pages\Auth\Login;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\DetectsApplicationDeprecations;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use DetectsApplicationDeprecations;
    use InteractsWithAdminPanel;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useAdminPanel();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function allowListedEmailProvider(): array
    {
        return [
            'rumenk98@gmail.com' => ['rumenk98@gmail.com'],
            'g.kristijan@yahoo.com' => ['g.kristijan@yahoo.com'],
        ];
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeLivewire(Login::class)
            ->assertSee('Doctors Gonovski');
    }

    public function test_guest_is_redirected_to_login_from_panel_pages(): void
    {
        $post = PostFactory::new()->create();

        foreach ($this->protectedPanelUrls($post) as $url) {
            $this->get($url)->assertRedirect(Filament::getLoginUrl());
        }
    }

    #[DataProvider('allowListedEmailProvider')]
    public function test_allow_listed_admin_can_open_the_dashboard(string $email): void
    {
        $this->actingAs($this->createPanelAdmin($email))
            ->get(Dashboard::getUrl())
            ->assertOk()
            ->assertSee('Doctors Gonovski');
    }

    public function test_user_outside_the_allow_list_is_forbidden_everywhere_in_the_panel(): void
    {
        $post = PostFactory::new()->create();

        $this->actingAs($this->createUserOutsideAllowList());

        foreach ($this->protectedPanelUrls($post) as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_admin_pages_render_without_application_deprecations(): void
    {
        $post = PostFactory::new()->withExternalUrl()->create();

        $this->actingAs($this->createPanelAdmin());

        $deprecations = $this->collectApplicationDeprecations(function () use ($post): void {
            foreach ($this->protectedPanelUrls($post) as $url) {
                $this->get($url)->assertOk();
            }
        });

        $this->assertSame([], $deprecations);
    }

    public function test_allow_listed_admin_can_log_in(): void
    {
        $admin = $this->createPanelAdmin();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(Filament::getUrl());

        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_outside_the_allow_list_cannot_log_in_with_a_valid_password(): void
    {
        $user = $this->createUserOutsideAllowList();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        $admin = $this->createPanelAdmin();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'not-the-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    /**
     * @return list<string>
     */
    private function protectedPanelUrls(Post $post): array
    {
        return [
            Dashboard::getUrl(),
            PostResource::getUrl('index'),
            PostResource::getUrl('create'),
            PostResource::getUrl('edit', ['record' => $post]),
            SitemapGenerator::getUrl(),
        ];
    }
}
