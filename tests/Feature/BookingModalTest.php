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

    public function test_each_doctor_card_opens_the_window_for_that_doctor(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        foreach (['kulevska-gonovska', 'gonovski'] as $doctor) {
            $this->assertStringContainsString(
                'href="'.route('contact', ['lekar' => $doctor]).'#zapitvane" data-booking="'.$doctor.'"',
                $html,
            );
        }

        $this->assertStringContainsString('x-show="!doctor || doctor === \'gonovski\'"', $html);
        $this->assertStringContainsString('Вижте и другия лекар', $html);
    }

    public function test_the_floating_mobile_button_opens_the_window_instead_of_calling_one_doctor(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-booking aria-label="Обади се или запази час"', $html);
    }

    public function test_every_phone_number_belongs_to_the_right_doctor(): void
    {
        $html = (string) $this->get('/doctors')->assertOk()->getContent();
        $start = (int) strpos($html, 'alt="Д-р Иванка Кулевска-Гоновска"');
        $kulevskaProfile = substr($html, $start, (int) strpos($html, 'alt="Д-р Кристиян Гоновски"') - $start);

        $this->assertStringContainsString('href="tel:+359897707804"', $kulevskaProfile);
        $this->assertStringContainsString('https://wa.me/359897707804', $kulevskaProfile);
        $this->assertStringNotContainsString('359899152547', $kulevskaProfile);

        $home = (string) $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#Кардиолог</span>\s*\+359 897 70 7804#u', $home);
        $this->assertMatchesRegularExpression('#Ортопед</span>\s*\+359 899 15 2547#u', $home);
    }

    public function test_gonovski_profile_offers_phone_and_inquiry_but_no_online_booking(): void
    {
        $html = (string) $this->get('/doctors')->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('contact', ['lekar' => 'gonovski']).'#zapitvane"', $html);
        $this->assertStringContainsString('href="tel:+359899152547"', $html);
        $this->assertSame(1, substr_count($html, 'Запази час онлайн'));
    }
}
