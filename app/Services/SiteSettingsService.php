<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SiteSettingsService
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, UploadedFile|null>  $files
     */
    public function update(array $attributes, array $files = []): SiteSetting
    {
        $setting = SiteSetting::query()->firstOrNew();
        $disk = Storage::disk('public');
        $newPaths = [];
        $oldPaths = [];

        if (($attributes['remove_og_image'] ?? false) && ! isset($files['og_image'])) {
            $oldPath = $setting->og_image_path;

            if (filled($oldPath)) {
                $oldPaths[] = $oldPath;
            }

            $attributes['og_image_path'] = null;
        }

        unset($attributes['remove_og_image']);

        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path', 'apple_touch_icon' => 'apple_touch_icon_path', 'og_image' => 'og_image_path'] as $fileKey => $column) {
            $file = $files[$fileKey] ?? null;

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $newPath = $file->store('site-settings', 'public');
            $newPaths[] = $newPath;
            $oldPath = $setting->{$column};

            if (filled($oldPath)) {
                $oldPaths[] = $oldPath;
            }

            $attributes[$column] = $newPath;
        }

        try {
            $savedSetting = DB::transaction(function () use ($setting, $attributes): SiteSetting {
                $setting->fill($attributes)->save();

                return $setting->fresh();
            });

            foreach ($oldPaths as $oldPath) {
                $disk->delete($oldPath);
            }

            return $savedSetting;
        } catch (\Throwable $exception) {
            foreach ($newPaths as $newPath) {
                if (is_string($newPath)) {
                    $disk->delete($newPath);
                }
            }

            throw $exception;
        }
    }

    public function deleteAsset(SiteSetting $setting, string $column): void
    {
        $path = $setting->{$column};

        if (blank($path)) {
            return;
        }

        $setting->forceFill([$column => null])->save();
        Storage::disk('public')->delete($path);
    }
}
