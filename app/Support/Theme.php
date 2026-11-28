<?php

namespace App\Support;

/** Theme attributes for the <html> tag (S3-32 FR-2). */
final class Theme
{
    public const VALUES = ['system', 'light', 'dark'];

    /**
     * For a member: data-theme-account (their saved choice) and, for light or dark, data-theme so the
     * page is drawn in that theme before any script runs. For a guest: nothing (the head script reads
     * the browser's saved choice). Starts with a space so it can follow the last attribute directly.
     */
    public static function htmlAttributes(): string
    {
        $user = auth()->user();

        if ($user === null) {
            return '';
        }

        $theme = in_array($user->theme, self::VALUES, true) ? $user->theme : 'system';
        $attributes = ' data-theme-account="'.e($theme).'"';

        if ($theme !== 'system') {
            $attributes .= ' data-theme="'.e($theme).'"';
        }

        return $attributes;
    }
}
