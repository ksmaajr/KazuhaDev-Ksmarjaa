<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        return view('videos', ['videos' => Video::orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request, true);

        Video::create(array_merge($data, ['sort_order' => (int) Video::max('sort_order') + 1]));

        return redirect()->route('videos.index')->with('success', 'Video ditambahkan.');
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $data = $this->validatePayload($request, false);

        if ($request->hasFile('file')) {
            $data['url'] = $this->storeFile($request->file('file'), $video);
        } elseif (blank($data['url'] ?? null)) {
            if ($video->isFile()) {
                unset($data['url']);
            } else {
                throw ValidationException::withMessages(['url' => 'Isi tautan video atau unggah file video.']);
            }
        } elseif ($video->isFile()) {
            Storage::disk('local')->delete($video->url);
        }

        $video->update($data);

        return redirect()->route('videos.index')->with('success', 'Video diperbarui.');
    }

    public function toggle(Video $video): RedirectResponse
    {
        $video->update(['is_active' => ! $video->is_active]);

        return redirect()->route('videos.index')->with('success', $video->is_active ? 'Video diaktifkan.' : 'Video disembunyikan.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        if ($video->isFile() && Storage::disk('local')->exists($video->url)) {
            Storage::disk('local')->delete($video->url);
        }

        $video->delete();

        return redirect()->route('videos.index')->with('success', 'Video dihapus.');
    }

    public function file(Video $video): BinaryFileResponse
    {
        abort_unless($video->isFile() && Storage::disk('local')->exists($video->url), 404);

        return response()->file(Storage::disk('local')->path($video->url), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function validatePayload(Request $request, bool $requireSource): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'url' => ['nullable', 'string', 'max:500'],
            'file' => ['nullable', 'file', 'mimes:mp4,webm,ogg,m4v', 'max:204800'],
        ]);

        if ($request->hasFile('file')) {
            $data['url'] = $this->storeFile($request->file('file'));
        }

        unset($data['file']);

        if ($requireSource && blank($data['url'] ?? null)) {
            throw ValidationException::withMessages([
                'url' => 'Isi tautan video atau unggah file video.',
            ]);
        }

        return $data;
    }

    private function storeFile($file, ?Video $current = null): string
    {
        if ($current && $current->isFile() && Storage::disk('local')->exists($current->url)) {
            Storage::disk('local')->delete($current->url);
        }

        return $file->store('videos', 'local');
    }
}
