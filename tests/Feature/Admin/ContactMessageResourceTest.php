<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ContactMessageResource;
use App\Filament\Resources\ContactMessageResource\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use Filament\Tables\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

class ContactMessageResourceTest extends TestCase
{
    use InteractsWithAdminPanel;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelAdmin();
    }

    public function test_inquiries_are_listed_newest_first_with_their_status(): void
    {
        $older = ContactMessage::factory()->handled()->create(['name' => 'Стар пациент', 'created_at' => now()->subDay()]);
        $newer = ContactMessage::factory()->create(['name' => 'Нов пациент', 'doctor' => 'gonovski']);

        $this->get(ContactMessageResource::getUrl('index'))
            ->assertOk()
            ->assertSeeInOrder(['Нов пациент', 'Стар пациент'])
            ->assertSee('Д-р Кристиян Гоновски');

        Livewire::test(ManageContactMessages::class)
            ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
            ->assertTableColumnStateSet('status', 'Ново', $newer)
            ->assertTableColumnStateSet('status', 'Обработено', $older)
            ->filterTable('handled_at', false)
            ->assertCanSeeTableRecords([$newer])
            ->assertCanNotSeeTableRecords([$older]);
    }

    public function test_the_navigation_badge_counts_unhandled_inquiries(): void
    {
        $this->assertNull(ContactMessageResource::getNavigationBadge());

        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->handled()->create();

        $this->assertSame('2', ContactMessageResource::getNavigationBadge());
    }

    public function test_an_inquiry_can_be_marked_handled_and_back(): void
    {
        $inquiry = ContactMessage::factory()->create();

        Livewire::test(ManageContactMessages::class)
            ->callTableAction('markHandled', $inquiry)
            ->assertHasNoTableActionErrors();

        $this->assertTrue($inquiry->refresh()->isHandled());

        Livewire::test(ManageContactMessages::class)
            ->assertTableActionHidden('markHandled', $inquiry)
            ->callTableAction('markUnhandled', $inquiry);

        $this->assertFalse($inquiry->refresh()->isHandled());
    }

    public function test_inquiries_can_be_marked_handled_in_bulk_and_deleted(): void
    {
        $inquiries = ContactMessage::factory()->count(3)->create();

        Livewire::test(ManageContactMessages::class)
            ->callTableBulkAction('markHandled', $inquiries->take(2))
            ->assertNotified('Обработени запитвания: 2');

        $this->assertSame(1, ContactMessage::query()->unhandled()->count());

        Livewire::test(ManageContactMessages::class)
            ->callTableAction(DeleteAction::class, $inquiries->last());

        $this->assertModelMissing($inquiries->last());
    }

    public function test_the_view_action_shows_the_whole_message(): void
    {
        $inquiry = ContactMessage::factory()->create([
            'phone' => '0888 123 456',
            'message' => 'Имам болка в коляното от две седмици и искам преглед при ортопед.',
        ]);

        Livewire::test(ManageContactMessages::class)
            ->mountTableAction('view', $inquiry)
            ->assertSee('Имам болка в коляното от две седмици и искам преглед при ортопед.')
            ->assertSee('tel:0888123456', false);
    }

    public function test_inquiries_cannot_be_created_from_the_admin(): void
    {
        $this->assertFalse(ContactMessageResource::canCreate());

        Livewire::test(ManageContactMessages::class)->assertActionDoesNotExist('create');
    }
}
