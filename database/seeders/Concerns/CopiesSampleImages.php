<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

trait CopiesSampleImages
{
    /**
     * Copy a bundled sample image from public/images into the public disk so it can be managed from the admin panel.
     */
    protected function copySampleImage(string $folder, string $fileName): ?string
    {
        $source = public_path('images/'.$folder.'/'.$fileName);

        if (! is_file($source)) {
            return null;
        }

        $path = $folder.'/'.$fileName;

        Storage::disk('public')->put($path, file_get_contents($source));

        return $path;
    }
}
