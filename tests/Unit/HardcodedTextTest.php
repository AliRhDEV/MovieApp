<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * S3-31: the interface is in English, Arabic and French, so text a member can read must go
 * through __(). This test fails when a view or a controller shows English text directly,
 * and the message says which file and line to fix.
 *
 * How to fix a failure: wrap the text in {{ __('Your sentence') }} (or __('…') in PHP) and add
 * "Your sentence" to lang/en.json, lang/ar.json and lang/fr.json.
 */
class HardcodedTextTest extends TestCase
{
    /** Text that is the same in every language (brand names, sample values). */
    private const ALLOWED = [
        'MovieApplication',
        'Movie',
        'App',
        'TMDB',
        'Google Calendar',
        'JustWatch',
        'you@example.com',
    ];

    public function test_views_have_no_untranslated_text(): void
    {
        $problems = [];

        foreach ($this->files('resources/views', '.blade.php') as $path => $code) {
            $clean = $this->stripBlade($code);

            // Text between tags.
            preg_match_all('/>([^<>]+)</', $clean, $nodes, PREG_OFFSET_CAPTURE);
            foreach ($nodes[1] as [$text, $offset]) {
                $this->check($problems, $path, $clean, $text, $offset);
            }

            // Attributes a member reads or hears.
            // (?<=\s): a real attribute, not data-placeholder="…".
            preg_match_all('/(?<=\s)(?:placeholder|title|aria-label|alt)="([^"]*)"/', $clean, $attributes, PREG_OFFSET_CAPTURE);
            foreach ($attributes[1] as [$text, $offset]) {
                $this->check($problems, $path, $clean, $text, $offset);
            }
        }

        $this->assertSame([], $problems, "Wrap this text in __() and add it to lang/en.json, ar.json and fr.json:\n".implode("\n", $problems));
    }

    public function test_messages_shown_to_members_are_translated(): void
    {
        $patterns = [
            // ->with('status', 'Text') / ->with('watchlist_error', "Text")
            '/->with\(\s*\'[a-z_]*(?:status|error)\'\s*,\s*[\'"][A-Za-z]/',
            // ->withErrors(['email' => 'Text']) / withMessages([...])
            '/(?:withErrors|withMessages)\(\[\s*\'[a-z_.]+\'\s*=>\s*[\'"][A-Za-z]/',
            // Response::deny('Text') and abort(404, 'Text')
            '/Response::deny\(\s*[\'"][A-Za-z]/',
            '/\babort\(\s*\d+\s*,\s*[\'"][A-Za-z]/',
        ];
        $problems = [];

        foreach ($this->files('app', '.php') as $path => $code) {
            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE);
                foreach ($matches[0] as [, $offset]) {
                    $problems[] = $path.':'.(substr_count(substr($code, 0, $offset), "\n") + 1);
                }
            }
        }

        $this->assertSame([], $problems, "Wrap these messages in __():\n".implode("\n", $problems));
    }

    /** @return array<string, string> relative path => contents */
    private function files(string $folder, string $suffix): array
    {
        $root = dirname(__DIR__, 2);
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root.'/'.$folder, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (str_ends_with($file->getFilename(), $suffix)) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $files[$relative] = (string) file_get_contents($file->getPathname());
            }
        }

        ksort($files);

        return $files;
    }

    /** Removes Blade code, comments, scripts and styles, keeping the line breaks so line numbers stay right. */
    private function stripBlade(string $code): string
    {
        $keepLines = fn (array $match): string => str_repeat("\n", substr_count($match[0], "\n"));

        foreach ([
            '/\{\{--.*?--\}\}/s',
            '/<!--.*?-->/s',
            '/<script\b.*?<\/script>/si',
            '/<style\b.*?<\/style>/si',
            '/@php\b(?!\s*\().*?@endphp/s',
            '/\{!!.*?!!\}/s',
            '/\{\{.*?\}\}/s',
            // @directive or @directive(...) with balanced brackets, e.g. @include('x', ['a' => 'b']).
            // Not after a letter or dot, so an e-mail like you@example.com is left alone.
            '/(?<![\w.])@[a-zA-Z]+\s*(\((?:[^()]++|(?1))*\))?/',
        ] as $pattern) {
            $code = preg_replace_callback($pattern, $keepLines, $code);
        }

        return $code;
    }

    private function check(array &$problems, string $path, string $clean, string $text, int $offset): void
    {
        $text = trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        // Brand names may sit next to symbols, e.g. "© 2026 MovieApplication" or "| MovieApplication".
        $rest = str_replace(self::ALLOWED, '', $text);

        if (preg_match('/[A-Za-z]{2,}/', $rest) !== 1 || str_contains($text, '://')) {
            return; // symbols, numbers, Arabic, brand names or a URL
        }

        $line = substr_count(substr($clean, 0, $offset), "\n") + 1;
        $problems[] = "{$path}:{$line}  \"{$text}\"";
    }
}
