<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Every English sentence must also exist in Arabic and French (S3-31 FR-7). */
class TranslationKeysTest extends TestCase
{
    public function test_arabic_and_french_have_every_english_key(): void
    {
        $english = $this->keys('en');

        foreach (['ar', 'fr'] as $locale) {
            $missing = array_values(array_diff($english, $this->keys($locale)));

            $this->assertSame([], $missing, "Missing in lang/{$locale}.json");
        }
    }

    /** @return list<string> */
    private function keys(string $locale): array
    {
        $path = dirname(__DIR__, 2)."/lang/{$locale}.json";
        $this->assertFileExists($path);

        $translations = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($translations, "lang/{$locale}.json is not valid JSON");

        return array_keys($translations);
    }
}
