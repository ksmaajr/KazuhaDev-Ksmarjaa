<?php

namespace Database\Seeders;

use App\Models\FeatureGroup;
use App\Models\FeatureHighlight;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        // Jangan menimpa hasil edit admin.
        if (FeatureGroup::exists()) {
            return;
        }

        $defaults = [
            'features_enabled' => '1',
            'features_eyebrow' => 'Feature Overview',
            'features_title' => 'Core ROS Features',
            'features_intro' => 'Explore player visuals, aim controls, weapon options, and interface customization.',
        ];

        foreach ($defaults as $name => $value) {
            if (Setting::valueFor($name) === '') {
                Setting::updateOrCreate(['name' => $name], ['value' => $value]);
            }
        }

        $groups = [
            [
                'title' => 'Player ESP & Radar',
                'description' => 'View player positions and essential information with configurable overlays.',
                'icon' => 'eye',
                'highlights' => [
                    'Player Boxes',
                    'Skeleton',
                    'Names & Distance',
                    'Radar',
                    'Player Filters',
                ],
            ],
            [
                'title' => 'Aimbot & Targeting',
                'description' => 'Adjust aim activation, target selection, and response to suit your setup.',
                'icon' => 'filter',
                'highlights' => [
                    'Aim Key',
                    'Head / Body',
                    'Target Circle',
                    'Aim Response',
                    'Player / Bot Filters',
                ],
            ],
            [
                'title' => 'Item & Vehicle ESP',
                'description' => 'Find items and supported vehicles with flexible visibility filters.',
                'icon' => 'package',
                'highlights' => [
                    'Item ESP',
                    'Item Search',
                    'Loot Filters',
                    'Vehicle & Motorcycle ESP',
                ],
            ],
            [
                'title' => 'Weapon Controls',
                'description' => 'Configure recoil and weapon handling options for supported weapons.',
                'icon' => 'gamepad',
                'highlights' => [
                    'No Recoil',
                    'Rapid Fire',
                    'Quick Change',
                    'Quick Scope',
                    'Fast Reload',
                ],
            ],
            [
                'title' => 'Movement & Camera',
                'description' => 'Adjust supported parachute behavior and third-person camera distance.',
                'icon' => 'activity',
                'highlights' => [
                    'Fast Parachute',
                    'Third-Person Distance',
                ],
            ],
            [
                'title' => 'Visual Customization',
                'description' => 'Personalize ESP styling and the in-game interface.',
                'icon' => 'grid',
                'highlights' => [
                    'Team Colors',
                    'Overlay Tuning',
                    'Theme Presets',
                    'Resizable Menu',
                    'Save Config',
                ],
            ],
            [
                'title' => 'Fast Healing',
                'description' => 'Experimental healing-animation adjustment.',
                'icon' => 'star',
                'is_experimental' => true,
                'is_active' => false,
                'experimental_note' => 'Experimental healing-animation adjustment. Faster actual healing has not been verified.',
                'highlights' => [],
            ],
        ];

        $order = 0;

        foreach ($groups as $key) {
            $group = FeatureGroup::create([
                'title' => $key['title'],
                'description' => $key['description'],
                'icon' => $key['icon'] ?? null,
                'is_experimental' => $key['is_experimental'] ?? false,
                'experimental_note' => $key['experimental_note'] ?? null,
                'sort_order' => ++$order,
                'is_active' => $key['is_active'] ?? true,
            ]);

            foreach ($key['highlights'] as $i => $text) {
                FeatureHighlight::create([
                    'feature_group_id' => $group->id,
                    'text' => $text,
                    'sort_order' => $i + 1,
                ]);
            }
        }
    }
}
