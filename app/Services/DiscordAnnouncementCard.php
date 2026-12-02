<?php

namespace App\Services;

class DiscordAnnouncementCard
{
    public static function make(string $category, string $title, int $color, array $sections, string $published, array $links = []): array
    {
        $components = [
            ['type' => 10, 'content' => '-# KAZUHADEV / '.$category."\n".'## '.$title],
        ];
        foreach ($sections as $section) {
            $components[] = ['type' => 14, 'divider' => true, 'spacing' => 1];
            $components[] = ['type' => 10, 'content' => $section];
        }
        $components[] = ['type' => 10, 'content' => '-# Published '.$published];
        if ($links !== []) {
            $components[] = ['type' => 1, 'components' => $links];
        }

        return [
            'flags' => 1 << 15,
            'components' => [['type' => 17, 'accent_color' => $color, 'components' => $components]],
            'allowed_mentions' => ['parse' => []],
        ];
    }
}
