<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        return view('videos', ['videos' => Video::orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Video::create(array_merge($data, ['sort_order' => (int) Video::max('sort_order') + 1]));

        return redirect()->route('videos.index')->with('success', 'Video ditambahkan.');
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $video->update($this->validated($request));

        return redirect()->route('videos.index')->with('success', 'Video diperbarui.');
    }

    public function toggle(Video $video): RedirectResponse
    {
        $video->update(['is_active' => ! $video->is_active]);

        return redirect()->route('videos.index')->with('success', $video->is_active ? 'Video diaktifkan.' : 'Video disembunyikan.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $video->delete();

        return redirect()->route('videos.index')->with('success', 'Video dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:500'],
        ]);
    }
}
