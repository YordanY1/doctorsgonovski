<?php

namespace Tests\Feature;

use Database\Factories\PostFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Regression guard for the JSON-LD block in layouts/app.blade.php.
 *
 * Laravel 12.x (after 12.10) registers a `@context` Blade directive. The raw JSON-LD key
 * "@context" was compiled into an unterminated PHP `if`, which made EVERY page return a 500
 * (ParseError: unexpected end of file, expecting endif). The template now escapes it as
 * "@@context"; these tests make sure the browser still receives the literal "@context" key.
 */
class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function publicUriProvider(): array
    {
        return [
            'home' => ['/'],
            'about' => ['/about'],
            'doctors' => ['/doctors'],
            'contact' => ['/contact'],
            'blog' => ['/blog'],
            'terms of use' => ['/terms-of-use'],
        ];
    }

    #[DataProvider('publicUriProvider')]
    public function test_json_ld_context_survives_blade_compilation(string $uri): void
    {
        $response = $this->get($uri);

        $this->assertStructuredDataIsIntact($response);
    }

    public function test_json_ld_context_survives_blade_compilation_on_a_blog_post(): void
    {
        $post = PostFactory::new()->create();

        $response = $this->get(route('blog.show', $post->slug));

        $this->assertStructuredDataIsIntact($response);
    }

    public function test_json_ld_block_is_valid_schema_org_medical_clinic(): void
    {
        $json = $this->extractJsonLd($this->get('/')->assertOk());

        $this->assertSame('https://schema.org', $json['@context']);
        $this->assertSame('MedicalClinic', $json['@type']);
        $this->assertSame('Doctors Gonovski', $json['name']);
        $this->assertSame(url('/'), $json['url']);
        $this->assertSame(asset('images/logo_heart-1.png'), $json['image']);
        $this->assertSame('PostalAddress', $json['address']['@type']);
        $this->assertSame('Пловдив', $json['address']['addressLocality']);
        $this->assertSame(['Cardiovascular', 'Orthopedic'], $json['medicalSpecialty']);
    }

    private function assertStructuredDataIsIntact(TestResponse $response): void
    {
        $response->assertOk()
            ->assertSee('"@context": "https://schema.org"', false)
            ->assertDontSee('@@context', false);

        $this->assertSame('https://schema.org', $this->extractJsonLd($response)['@context']);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractJsonLd(TestResponse $response): array
    {
        $matched = preg_match(
            '#<script type="application/ld\+json">(.*?)</script>#s',
            (string) $response->getContent(),
            $matches,
        );

        $this->assertSame(1, $matched, 'The JSON-LD <script> block is missing from the layout.');

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
