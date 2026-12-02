<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Wraps the part of a text that matches the search in <mark>, after escaping everything (S4-16 UI-1). */
class SearchHighlight
{
    public static function mark(?string $text, string $query): HtmlString
    {
        $text = (string) $text;
        $query = trim($query);

        if ($query === '') {
            return new HtmlString(e($text));
        }

        // The query is matched literally: preg_quote keeps "50%_off" or "a.b" from acting as a pattern.
        $parts = preg_split('/('.preg_quote($query, '/').')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return new HtmlString(e($text));
        }

        $html = '';
        foreach ($parts as $index => $part) {
            $html .= $index % 2 === 1 ? '<mark>'.e($part).'</mark>' : e($part);
        }

        return new HtmlString($html);
    }
}
