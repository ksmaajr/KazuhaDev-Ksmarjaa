<?php

namespace App\Support;

/**
 * Per-product card accent colors.
 *
 * Only allow-listed tokens or validated hex colors are stored — never raw CSS.
 * Each card scopes its accent via a CSS custom property (--pkg-accent) so one
 * product's color cannot leak into another. Theme stays dark purple.
 */
final class ProductAppearance
{
    public const PRESETS = [
        'purple' => '#b18cff',
        'cyan' => '#5fd3e8',
        'pink' => '#f472b6',
        'amber' => '#f0b45b',
        'emerald' => '#58d68d',
    ];

    public const DEFAULT = 'purple';

    public static function presets(): array
    {
        return self::PRESETS;
    }

    public static function isValid(?string $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (array_key_exists(strtolower($value), self::PRESETS)) {
            return true;
        }

        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $value);
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $trimmed = trim($value);
        if (array_key_exists(strtolower($trimmed), self::PRESETS)) {
            return strtolower($trimmed);
        }
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $trimmed)) {
            return strtolower($trimmed);
        }

        return self::DEFAULT;
    }

    /**
     * CSS custom-property value and derived contrast-safe accent override for a
     * card. Returns ['accent' => '#hex', 'isCustom' => bool].
     */
    public static function css(?string $value): array
    {
        $name = self::normalize($value);
        if ($name !== null && ! str_starts_with($name, '#')) {
            return ['accent' => self::PRESETS[$name], 'token' => $name, 'isCustom' => false];
        }

        return ['accent' => $name ?? self::PRESETS[self::DEFAULT], 'token' => $name, 'isCustom' => $name !== null];
    }
}
