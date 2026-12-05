<?php

namespace App\Http\Controllers;

use App\Models\FeatureGroup;
use App\Models\FeatureHighlight;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeatureGroupController extends Controller
{
    private const ICONS = ['eye', 'package', 'settings', 'filter', 'gamepad', 'activity', 'grid', 'moon', 'star', 'shield', 'sparkles'];

    public function index(): View
    {
        return view('features', [
            'groups' => FeatureGroup::withCount('highlights')->ordered()->get(),
            'settings' => $this->readSettings(),
            'icons' => self::ICONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateGroup($request);

        $group = FeatureGroup::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'is_experimental' => (bool) ($validated['is_experimental'] ?? false),
            'experimental_note' => $validated['experimental_note'] ?? null,
            'sort_order' => (int) FeatureGroup::max('sort_order') + 1,
            'is_active' => true,
        ]);

        $this->syncHighlights($group, $request->input('highlights', []));

        return redirect()->route('features.index')->with('success', 'Kelompok fitur ditambahkan.');
    }

    public function update(Request $request, FeatureGroup $group): RedirectResponse
    {
        $validated = $this->validateGroup($request);

        $group->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'is_experimental' => (bool) ($validated['is_experimental'] ?? false),
            'experimental_note' => $validated['experimental_note'] ?? null,
        ]);

        $this->syncHighlights($group, $request->input('highlights', []));

        return redirect()->route('features.index')->with('success', 'Kelompok fitur diperbarui.');
    }

    public function toggle(FeatureGroup $group): RedirectResponse
    {
        $group->update(['is_active' => ! $group->is_active]);

        return redirect()->route('features.index')->with('success', $group->is_active ? 'Kelompok ditampilkan.' : 'Kelompok disembunyikan.');
    }

    public function move(Request $request, FeatureGroup $group): RedirectResponse
    {
        $direction = $request->boolean('down') ? 'down' : 'up';
        $ids = FeatureGroup::orderBy('sort_order')->orderBy('id')->pluck('id')->values();
        $index = $ids->search($group->id);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && $target >= 0 && $target < $ids->count()) {
            $a = FeatureGroup::findOrFail($ids[$index]);
            $b = FeatureGroup::findOrFail($ids[$target]);
            [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
            $a->save();
            $b->save();
        }

        return redirect()->route('features.index')->with('success', 'Urutan kelompok diperbarui.');
    }

    public function destroy(FeatureGroup $group): RedirectResponse
    {
        $group->delete();

        return redirect()->route('features.index')->with('success', 'Kelompok fitur dihapus.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'features_enabled' => ['sometimes', 'boolean'],
            'features_eyebrow' => ['nullable', 'string', 'max:80'],
            'features_title' => ['nullable', 'string', 'max:120'],
            'features_intro' => ['nullable', 'string', 'max:500'],
        ]);

        Setting::updateOrCreate(['name' => 'features_enabled'], ['value' => ($validated['features_enabled'] ?? false) ? '1' : '0']);
        Setting::updateOrCreate(['name' => 'features_eyebrow'], ['value' => trim($validated['features_eyebrow'] ?? '')]);
        Setting::updateOrCreate(['name' => 'features_title'], ['value' => trim($validated['features_title'] ?? '')]);
        Setting::updateOrCreate(['name' => 'features_intro'], ['value' => trim($validated['features_intro'] ?? '')]);

        return redirect()->route('features.index')->with('success', 'Pengaturan section ROS Features disimpan.');
    }

    private function validateGroup(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:30', 'in:'.implode(',', self::ICONS)],
            'is_experimental' => ['sometimes', 'boolean'],
            'experimental_note' => ['nullable', 'string', 'max:500'],
            'highlights' => ['nullable', 'array'],
            'highlights.*' => ['required', 'string', 'max:500'],
        ]);
    }

    private function syncHighlights(FeatureGroup $group, array $rawHighlights): void
    {
        $items = collect($rawHighlights)
            ->map(static fn ($h) => is_string($h) ? trim($h) : '')
            ->filter(static fn ($h) => $h !== '')
            ->values();

        $group->highlights()->delete();

        foreach ($items as $i => $text) {
            FeatureHighlight::create([
                'feature_group_id' => $group->id,
                'text' => $text,
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function readSettings(): array
    {
        return [
            'features_enabled' => (bool) filter_var(Setting::valueFor('features_enabled', '1'), FILTER_VALIDATE_BOOLEAN),
            'features_eyebrow' => Setting::valueFor('features_eyebrow', 'Feature Overview'),
            'features_title' => Setting::valueFor('features_title', 'Explore ROS Features'),
            'features_intro' => Setting::valueFor('features_intro', 'Explore player visuals, aim controls, weapon options, and a customizable in-game interface.'),
        ];
    }
}
