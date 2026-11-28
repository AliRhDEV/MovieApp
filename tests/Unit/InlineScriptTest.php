<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * S3-34 BR-3: the Content-Security-Policy only runs inline scripts that carry the page's nonce, and it
 * blocks inline event handlers. This test finds both in the views, so a page does not break silently.
 *
 * How to fix a failure:
 * - inline <script>: write <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
 * - onsubmit="return confirm('…')": use data-confirm="{{ __('…') }}" (public/js/confirm.js asks the question)
 * - other onclick="…": move the code to a file in public/js and listen with addEventListener
 */
class InlineScriptTest extends TestCase
{
    public function test_views_have_no_inline_script_without_nonce_and_no_inline_handlers(): void
    {
        $root = dirname(__DIR__, 2);
        $problems = [];

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/views', RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $code = (string) file_get_contents($file->getPathname());
            $path = substr($file->getPathname(), strlen($root) + 1);

            preg_match_all('/<script\b[^>]*>/i', $code, $scripts, PREG_OFFSET_CAPTURE);
            foreach ($scripts[0] as [$tag, $offset]) {
                if (! preg_match('/\bsrc=/i', $tag) && ! preg_match('/\bnonce=/i', $tag)) {
                    $problems[] = $path.':'.(substr_count(substr($code, 0, $offset), "\n") + 1).'  inline <script> without nonce';
                }
            }

            preg_match_all('/<[a-z][^>]*\s(on[a-z]+)=["\']/i', $code, $handlers, PREG_OFFSET_CAPTURE);
            foreach ($handlers[1] as [$attribute, $offset]) {
                $problems[] = $path.':'.(substr_count(substr($code, 0, $offset), "\n") + 1).'  inline '.$attribute.' handler';
            }
        }

        $this->assertSame([], $problems, "The Content-Security-Policy would block these:\n".implode("\n", $problems));
    }
}
