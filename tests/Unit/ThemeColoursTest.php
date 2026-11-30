<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * S3-32 FR-1: every colour in the stylesheets is a token, so both themes stay complete.
 * Literal colours are only allowed inside the :root token blocks. To add a colour, add a token to
 * :root (dark) and to both light blocks at the end of app.css, then use var(--your-token).
 */
class ThemeColoursTest extends TestCase
{
    public function test_no_colour_is_written_outside_the_token_blocks(): void
    {
        $problems = [];

        foreach (['app.css', 'heatmap.css', 'who-to-follow.css', 'api-tokens.css', 'assistant.css'] as $file) {
            $css = (string) file_get_contents(dirname(__DIR__, 2).'/public/css/'.$file);

            // Blank out the token blocks (:root, :root[data-theme="light"], :root:not([data-theme])),
            // keeping line breaks so the reported line numbers stay right.
            $css = preg_replace_callback('/:root[^{]*\{[^}]*\}/', fn (array $m) => str_repeat("\n", substr_count($m[0], "\n")), $css);

            preg_match_all('/#[0-9a-fA-F]{3,8}\b|rgba?\(\s*\d|hsla?\(\s*\d|:\s*(?:white|black)\b/', $css, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[0] as [$text, $offset]) {
                $problems[] = $file.':'.(substr_count(substr($css, 0, $offset), "\n") + 1).'  '.$text;
            }
        }

        $this->assertSame([], $problems, "Use a theme token instead of a literal colour:\n".implode("\n", $problems));
    }

    public function test_the_light_theme_defines_every_colour_it_changes_in_both_places(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/public/css/app.css');

        preg_match('/:root\[data-theme="light"\]\s*\{([^}]*)\}/', $css, $explicit);
        preg_match('/:root:not\(\[data-theme\]\)\s*\{([^}]*)\}/', $css, $system);
        $this->assertNotEmpty($explicit, 'Missing :root[data-theme="light"] block');
        $this->assertNotEmpty($system, 'Missing the prefers-color-scheme: light block');

        $names = fn (string $block) => preg_match_all('/(--[a-z0-9-]+)\s*:/', $block, $m) ? $m[1] : [];

        // "Light" chosen in the switch and "System" on a light OS must look the same.
        $this->assertSame($names($explicit[1]), $names($system[1]));
    }
}
