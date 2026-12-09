<?php

namespace App\Services;

use App\Models\SiteSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InstitutionalContentService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateSection(SiteSection $section, array $attributes, ?UploadedFile $image = null): SiteSection
    {
        $disk = Storage::disk('public');
        $oldPath = $section->image_path;
        $newPath = null;

        if ($image instanceof UploadedFile) {
            $newPath = $image->store('institutional-content', 'public');
            $attributes['image_path'] = $newPath;
        } elseif (($attributes['remove_image'] ?? false) === true) {
            $attributes['image_path'] = null;
        }

        unset($attributes['remove_image']);

        try {
            $savedSection = DB::transaction(function () use ($section, $attributes): SiteSection {
                $section->fill($attributes)->save();

                return $section->fresh();
            });

            if ($oldPath !== null && ($newPath !== null || $savedSection->image_path === null)) {
                $disk->delete($oldPath);
            }

            return $savedSection;
        } catch (\Throwable $exception) {
            if (is_string($newPath)) {
                $disk->delete($newPath);
            }

            throw $exception;
        }
    }

    public function deleteSectionImage(SiteSection $section): void
    {
        $path = $section->image_path;

        if (blank($path)) {
            return;
        }

        DB::transaction(function () use ($section): void {
            $section->forceFill(['image_path' => null])->save();
        });

        Storage::disk('public')->delete($path);
    }
}
