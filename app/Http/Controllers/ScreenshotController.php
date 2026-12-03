<?php

namespace App\Http\Controllers;

use App\Models\Screenshot;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ScreenshotController extends Controller
{
    public function index(Request $request): View
    {
        $layout = Setting::valueFor('landing_gallery_layout', 'masonry');
        if (! in_array($layout, ['masonry', 'banner', 'uniform'], true)) {
            $layout = 'masonry';
        }

        return view('screenshots', ['screenshots' => Screenshot::orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString(), 'layout' => $layout]);
    }

    public function saveLayout(Request $request): RedirectResponse
    {
        $layout = $request->validate(['layout' => ['required', 'string', 'in:masonry,banner,uniform']])['layout'];
        Setting::updateOrCreate(['name' => 'landing_gallery_layout'], ['value' => $layout]);

        return redirect()->route('screenshots.index')->with('success', 'Tata letak galeri disimpan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request, true);
        unset($data['image']);
        $file = $this->storeImage($request->file('image'), null);

        Screenshot::create(array_merge($data, $file, ['sort_order' => (int) Screenshot::max('sort_order') + 1]));

        return redirect()->route('screenshots.index')->with('success', 'Screenshot ditambahkan.');
    }

    public function update(Request $request, Screenshot $screenshot): RedirectResponse
    {
        $data = $this->validatePayload($request, false);
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data = array_merge($data, $this->storeImage($request->file('image'), $screenshot));
        }

        $screenshot->update($data);

        return redirect()->route('screenshots.index')->with('success', 'Screenshot diperbarui.');
    }

    public function toggle(Screenshot $screenshot): RedirectResponse
    {
        $screenshot->update(['is_active' => ! $screenshot->is_active]);

        return redirect()->route('screenshots.index')->with('success', $screenshot->is_active ? 'Screenshot diaktifkan.' : 'Screenshot disembunyikan.');
    }

    public function destroy(Screenshot $screenshot): RedirectResponse
    {
        $this->deleteImage($screenshot);
        $screenshot->delete();

        return redirect()->route('screenshots.index')->with('success', 'Screenshot dihapus.');
    }

    public function image(Screenshot $screenshot): BinaryFileResponse
    {
        abort_unless($screenshot->is_active && $screenshot->image_path && Storage::disk('local')->exists($screenshot->image_path), 404);

        return response()->file(Storage::disk('local')->path($screenshot->image_path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=300']);
    }

    private function validatePayload(Request $request, bool $imageRequired): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function storeImage($file, ?Screenshot $current): array
    {
        if ($current && $current->image_path) {
            Storage::disk('local')->delete($current->image_path);
        }

        $path = $file->store('screenshots', 'local');
        $size = getimagesize(Storage::disk('local')->path($path));

        return ['image_path' => $path, 'width' => $size[0] ?? null, 'height' => $size[1] ?? null];
    }

    private function deleteImage(Screenshot $screenshot): void
    {
        if ($screenshot->image_path) {
            Storage::disk('local')->delete($screenshot->image_path);
        }
    }
}
