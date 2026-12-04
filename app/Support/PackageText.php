<?php

namespace App\Support;

final class PackageText
{
    /**
     * Split a package description into display points.
     *
     * Point separators are the bullet character (•) and newlines only — never
     * "+", hyphens, numbers, or ordinary punctuation. Empty points are dropped
     * and consecutive duplicates are collapsed.
     *
     * @return list<string>
     */
    public static function points(string $description): array
    {
        $text = trim($description);
        if ($text === '') {
            return [];
        }

        // Normalise line endings before splitting.
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $points = [];
        foreach (preg_split('/\s*•\s*/u', $text) as $block) {
            foreach (preg_split('/\n+/u', trim($block)) as $line) {
                $line = trim($line);
                if ($line !== '' && ! in_array($line, $points, true)) {
                    $points[] = $line;
                }
            }
        }

        return $points;
    }
}
