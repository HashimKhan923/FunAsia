<?php

namespace Tests\Feature\Phase6;

use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_site_speaks_english_spanish_and_french(): void
    {
        $this->assertSame(['en', 'es', 'fr'], array_keys(Locale::all()));
        foreach (['ur', 'hi', 'bn'] as $code) {
            $this->assertFalse(Locale::isSupported($code), "{$code} is still offered");
        }
    }

    #[Test]
    public function visitors_can_switch_language(): void
    {
        $this->from('/')->post('/language', ['locale' => 'es'])->assertRedirect('/');

        $this->withSession([Locale::COOKIE => 'es'])->get('/')
            ->assertOk()
            ->assertSee('<html lang="es" dir="ltr">', false);

        $this->withSession([Locale::COOKIE => 'fr'])->get('/')
            ->assertSee('<html lang="fr" dir="ltr">', false);
    }

    #[Test]
    public function the_browser_language_is_used_until_the_visitor_chooses(): void
    {
        $this->withHeader('Accept-Language', 'fr-CA,fr;q=0.9,en;q=0.5')->get('/')->assertSee('<html lang="fr"', false);
        $this->withHeader('Accept-Language', 'de-DE')->get('/')->assertSee('<html lang="en"', false);
    }

    #[Test]
    public function unknown_languages_are_rejected_and_admin_stays_english(): void
    {
        $this->post('/language', ['locale' => 'xx'])->assertSessionHasErrors('locale');

        $this->withSession([Locale::COOKIE => 'fr'])->get('/admin/login')->assertSee('lang="en"', false);
    }

    #[Test]
    public function translations_are_valid_json_and_keep_placeholders(): void
    {
        foreach (array_keys(Locale::all()) as $code) {
            $path = lang_path("{$code}.json");
            if (! is_file($path)) {
                continue;
            }
            $lines = json_decode((string) file_get_contents($path), true);
            $this->assertIsArray($lines, "{$code}.json is not valid JSON");

            foreach ($lines as $english => $translated) {
                preg_match_all('/:[a-z_]+/', $english, $expected);
                foreach ($expected[0] as $placeholder) {
                    $this->assertStringContainsString($placeholder, $translated, "{$code}: \"{$english}\" lost {$placeholder}");
                }
            }
        }
    }
}
