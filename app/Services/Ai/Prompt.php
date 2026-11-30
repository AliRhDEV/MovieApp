<?php

namespace App\Services\Ai;

/**
 * The system prompts live in resources/prompts/*.md, reviewed and versioned like code
 * (S4-21 NFR-4). {{name}} placeholders are filled in here; member text is never put
 * into a system prompt, it is sent separately as delimited data (FR-10).
 */
final class Prompt
{
    /** @param  array<string, string>  $values */
    public static function render(string $name, array $values = []): string
    {
        $template = (string) file_get_contents(resource_path('prompts/'.$name.'.md'));

        return strtr($template, collect($values)->mapWithKeys(fn ($value, $key) => ['{{'.$key.'}}' => $value])->all());
    }

    /** Wrap member-written text as data: a delimiter it cannot close itself (FR-10). */
    public static function block(string $tag, string $text): string
    {
        $text = str_ireplace(['<'.$tag.'>', '</'.$tag.'>'], '', $text);

        return '<'.$tag.">\n".$text."\n</".$tag.'>';
    }
}
