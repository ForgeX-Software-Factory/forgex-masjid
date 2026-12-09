<?php

namespace App\Modules\Mosques\Application;

final class SearchTerm
{
    /** Escape LIKE wildcards so user input is matched literally. */
    public static function escape(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term));
    }
}
