<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingModalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function pagesWithBookingButtons(): array
    {
        return [
            'home' => ['/'],
            'about' => ['/about'],
            'doctors' => ['/doctors'],
        ];
    }

    #[DataProvider('pagesWithBookingButtons')]
    public function test_booking_buttons_open_the_window_and_fall_back_to_the_contact_page(string $uri): void
    {
        $html = (string) $this->get($uri)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('contact'), '#').'" data-booking#', $html);
        $this->assertStringContainsString('data-booking-modal', $html);
        $this->assertStringNotContainsString('data-track="book"', $html);
    }

    public function test_the_window_offers_superdoc_only_where_online_booking_exists(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();
        $modal = substr($html, (int) strpos($html, 'data-booking-modal'));

        $this->assertSame(1, substr_count($modal, 'superdoc.bg/lekar/'));
        $this->assertStringContainsString('https://superdoc.bg/lekar/d-r-ivanka-kulevska-gonovska-9946', $modal);
        $this->assertStringContainsString('href="tel:+359897707804"', $modal);
        $this->assertStringContainsString('href="tel:+359899152547"', $modal);
        $this->assertStringContainsString('href="'.route('contact', ['lekar' => 'gonovski']).'#zapitvane"', $modal);
        $this->assertStringContainsString('href="'.route('contact', ['lekar' => 'kulevska-gonovska']).'#zapitvane"', $modal);
    }
}
