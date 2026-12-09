<?php

namespace App\Services;

use App\Models\PortfolioImage;
use App\Models\PortfolioItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PortfolioImageService
{
    public function store(
        PortfolioItem $item,
        UploadedFile $file,
        string $alt,
        ?string $caption,
        int $sortOrder = 0,
        bool $isCover = false,
    ): PortfolioImage {
        $disk = Storage::disk('public');
        $path = $file->store('portfolio', 'public');

        try {
            return DB::transaction(function () use ($item, $path, $alt, $caption, $sortOrder, $isCover): PortfolioImage {
                $image = $item->images()->create([
                    'disk' => 'public',
                    'path' => $path,
                    'alt' => trim($alt),
                    'caption' => filled($caption) ? trim($caption) : null,
                    'sort_order' => $sortOrder,
                    'is_cover' => $isCover,
                ]);

                return $image->fresh();
            });
        } catch (\Throwable $exception) {
            if (is_string($path)) {
                $disk->delete($path);
            }

            throw $exception;
        }
    }

    public function delete(PortfolioImage $image): void
    {
        DB::transaction(function () use ($image): void {
            $disk = Storage::disk($image->disk);
            $path = $image->path;

            $image->delete();

            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        });
    }

    public function setCover(PortfolioImage $image): PortfolioImage
    {
        return DB::transaction(function () use ($image): PortfolioImage {
            $image->portfolioItem->images()
                ->whereKeyNot($image->getKey())
                ->where('is_cover', true)
                ->update(['is_cover' => false]);

            $image->update(['is_cover' => true]);

            return $image->fresh();
        });
    }
}
