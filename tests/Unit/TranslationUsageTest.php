<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Every sentence passed to __(), @lang() or trans_choice() in views and app code
 * must exist in lang/en.json, so a forgotten key fails CI (S3-31).
 */
class TranslationUsageTest extends TestCase
{
    public function test_every_sentence_used_in_the_code_is_in_english_json(): void
    {
        $root = dirname(__DIR__, 2);
        $english = json_decode((string) file_get_contents($root.'/lang/en.json'), true);
        $this->assertIsArray($english, 'lang/en.json is not valid JSON');

        $missing = [];

        foreach (['resources/views', 'app'] as $folder) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root.'/'.$folder, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $code = (string) file_get_contents($file->getPathname());
                preg_match_all('/(?:__|@lang|trans_choice)\(\s*([\'"])((?:(?!\1)[^\\\\]|\\\\.)*)\1/', $code, $matches);

                foreach ($matches[2] as $key) {
                    $key = stripslashes($key);

                    if (! array_key_exists($key, $english)) {
                        $missing[] = $key.'  ←  '.substr($file->getPathname(), strlen($root) + 1);
                    }
                }
            }
        }

        $this->assertSame(
            [],
            array_values(array_unique($missing)),
            'Add these sentences to lang/en.json, lang/ar.json and lang/fr.json'
        );
    }
}
