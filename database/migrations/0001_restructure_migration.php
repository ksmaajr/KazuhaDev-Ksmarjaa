<?php

use App\Models\FeatureGroup;
use App\Models\FeatureHighlight;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;

return new class extends Migration
{
    /**
     * Rancang ulang data section ROS Features menjadi 6 kartu utama yang ringkas.
     *
     * Transformasi direncanakan: grup yang cocok diperbarui in-place (judul,
     * deskripsi, ikon, tag) dan grup lain disembunyikan (is_active=false) tanpa
     * menghapus baris apa pun. Konten lama tetap tersimpan dan masih dikelola
     * di dashboard. Settings heading/intro disesuaikan ke copy publik baru.
     */
    public function up(): void
    {
        $renames = [
            'Aimbot Controls' => 'Aimbot & Targeting',
            'Weapon Features' => 'Weapon Controls',
            'ESP Visual Customization' => 'Visual Customization',
        ];

        foreach ($renames as $old => $new) {
            FeatureGroup::where('title', $old)->update(['title' => $new]);
        }

        $cards = [
            [
                'title' => 'Player ESP & Radar',
                'description' => 'View player positions and essential information with configurable overlays.',
                'icon' => 'eye',
                'tags' => ['Player Boxes', 'Skeleton', 'Names & Distance', 'Radar', 'Player Filters'],
            ],
            [
                'title' => 'Aimbot & Targeting',
                'description' => 'Adjust aim activation, target selection, and response to suit your setup.',
                'icon' => 'filter',
                'tags' => ['Aim Key', 'Head / Body', 'Target Circle', 'Aim Response', 'Player / Bot Filters'],
            ],
            [
                'title' => 'Item & Vehicle ESP',
                'description' => 'Find items and supported vehicles with flexible visibility filters.',
                'icon' => 'package',
                'tags' => ['Item ESP', 'Item Search', 'Loot Filters', 'Vehicle & Motorcycle ESP'],
            ],
            [
                'title' => 'Weapon Controls',
                'description' => 'Configure recoil and weapon handling options for supported weapons.',
                'icon' => 'gamepad',
                'tags' => ['No Recoil', 'Rapid Fire', 'Quick Change', 'Quick Scope', 'Fast Reload'],
            ],
            [
                'title' => 'Movement & Camera',
                'description' => 'Adjust supported parachute behavior and third-person camera distance.',
                'icon' => 'activity',
                'tags' => ['Fast Parachute', 'Third-Person Distance'],
            ],
            [
                'title' => 'Visual Customization',
                'description' => 'Personalize ESP styling and the in-game interface.',
                'icon' => 'grid',
                'tags' => ['Team Colors', 'Overlay Tuning', 'Theme Presets', 'Resizable Menu', 'Save Config'],
            ],
        ];

        $order = 0;

        foreach ($cards as $card) {
            $order++;

            $group = FeatureGroup::where('title', $card['title'])->first();

            $payload = [
                'description' => $card['description'],
                'icon' => $card['icon'],
                'is_experimental' => false,
                'experimental_note' => null,
                'sort_order' => $order,
                'is_active' => true,
            ];

            if (! $group) {
                $group = FeatureGroup::create(['title' => $card['title']] + $payload);
            } else {
                $group->update($payload);
            }

            $group->highlights()->delete();

            foreach ($card['tags'] as $i => $tag) {
                FeatureHighlight::create([
                    'feature_group_id' => $group->id,
                    'text' => $tag,
                    'sort_order' => $i + 1,
                ]);
            }
        }

        $activeTitles = Collection::make($cards)->pluck('title');

        FeatureGroup::whereNotIn('title', $activeTitles)->get()->each(function (FeatureGroup $group): void {
            $group->update(['is_active' => false, 'sort_order' => 100 + (int) $group->id]);
        });

        Setting::updateOrCreate(['name' => 'features_title'], ['value' => 'Core ROS Features']);
        Setting::updateOrCreate(['name' => 'features_intro'], ['value' => 'Explore player visuals, aim controls, weapon options, and interface customization.']);
    }

    public function down(): void
    {
        // Rollback dilakukan melalui restore backup database (transformasi ini
        // direncanakan satu kali; tanpa snapshot tidak dapat memulihkan data lama).
    }
};
