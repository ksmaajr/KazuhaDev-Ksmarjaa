<?php

namespace Database\Seeders;

use App\Models\Screenshot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ScreenshotPlaceholderSeeder extends Seeder
{
    /**
     * Isi galeri landing dengan ilustrasi sementara (bukan screenshot resmi ROS).
     * Idempotent: hanya berjalan bila belum ada placeholder sama sekali.
     */
    public function run(): void
    {
        if (Screenshot::where('is_placeholder', true)->exists()) {
            return;
        }

        $source = database_path('seeders/assets/screenshots');

        $placeholders = [
            'p-ridge.svg' => 'Ilustrasi sementara · Punggung bukit senja',
            'p-scout.svg' => 'Ilustrasi sementara · Pos pantau di lembah',
            'p-pines.svg' => 'Ilustrasi sementara · Rimba berkabut',
        ];

        $order = (int) Screenshot::max('sort_order') + 1;

        foreach ($placeholders as $file => $title) {
            $path = $source.DIRECTORY_SEPARATOR.$file;

            if (! is_file($path)) {
                continue;
            }

            $target = 'screenshots/placeholders/'.$file;
            Storage::disk('local')->put($target, file_get_contents($path));

            Screenshot::create([
                'title' => $title,
                'image_path' => $target,
                'width' => 1280,
                'height' => 720,
                'sort_order' => $order++,
                'is_active' => true,
                'is_placeholder' => true,
            ]);
        }
    }
}
