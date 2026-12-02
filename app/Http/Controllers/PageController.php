<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Public About, Privacy policy and Terms of use pages (S4-19).
 * The texts are Markdown files in resources/content, one per language
 * (privacy.md is English, privacy.fr.md and privacy.ar.md are translations),
 * so anyone in the team can edit them without touching PHP.
 */
class PageController extends Controller
{
    /** Pages that get a table of contents at the top (UI-1). */
    private const WITH_CONTENTS = ['privacy', 'terms'];

    public function show(string $page): View
    {
        $source = File::get($this->path($page));

        // The first line of each file is "Updated: YYYY-MM-DD".
        $updatedAt = null;
        if (preg_match('/\AUpdated:\s*(\d{4}-\d{2}-\d{2})\s*\R/', $source, $match)) {
            $updatedAt = Carbon::parse($match[1]);
            $source = substr($source, strlen($match[0]));
        }

        $title = Str::of($source)->match('/^#\s+(.+)$/m')->trim()->toString();
        $source = preg_replace('/^#\s+.+$/m', '', $source, 1);

        $source = str_replace(
            '{contact}',
            config('legal.contact_email') ?: __('any member of the project team'),
            $source,
        );

        // Safe mode: raw HTML is removed and javascript: links are blocked (NFR-1).
        $html = Str::markdown($source, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        // Give every section an id so the table of contents can link to it.
        $sections = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $heading) use (&$sections) {
            $id = 'section-'.(count($sections) + 1);
            $sections[$id] = html_entity_decode(strip_tags($heading[1]), ENT_QUOTES | ENT_HTML5);

            return '<h2 id="'.$id.'">'.$heading[1].'</h2>';
        }, $html);

        return view('pages.show', [
            'title' => $title,
            'html' => $html,
            'updatedAt' => $updatedAt,
            'sections' => in_array($page, self::WITH_CONTENTS, true) ? $sections : [],
        ]);
    }

    /** The file in the current language, or the English one when there is no translation. */
    private function path(string $page): string
    {
        $translated = resource_path('content/'.$page.'.'.app()->getLocale().'.md');

        return File::exists($translated) ? $translated : resource_path('content/'.$page.'.md');
    }
}
