<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Saves the photo the Director uploads for an itinerary.
 *
 * The upload is never stored as it came: it is decoded and drawn again as a fresh JPEG at most 1920 px wide
 * (so anything hidden inside the file is thrown away, and the page stays light), under a random name.
 * Files go to public/images/itineraries, so no storage link is needed.
 */
class ItineraryImage
{
    public const FOLDER = 'images/itineraries';

    private const MAX_WIDTH = 1920;

    /** @return string The path to keep in the database, relative to the public folder. */
    public function store(UploadedFile $file): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('The PHP GD extension is not enabled, so pictures cannot be processed.');
        }

        $info = @getimagesize($file->getRealPath());

        $source = match ($info['mime'] ?? null) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'image/png' => @imagecreatefrompng($file->getRealPath()),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
            default => false,
        };

        if ($source === false) {
            throw new RuntimeException('That file could not be read as a picture.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_WIDTH / $width);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));   // PNG transparency becomes white
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        File::ensureDirectoryExists(public_path(self::FOLDER));
        $path = self::FOLDER.'/'.Str::lower((string) Str::ulid()).'.jpg';

        // The GD images are freed automatically when they go out of scope (imagedestroy() is deprecated in PHP 8.5).
        $saved = imagejpeg($canvas, public_path($path), 82);

        if (! $saved) {
            throw new RuntimeException('The picture could not be saved.');
        }

        return $path;
    }

    /** Removes a picture this class saved. The seeded photos in other folders are never touched. */
    public function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, self::FOLDER.'/') && ! str_contains($path, '..')) {
            File::delete(public_path($path));
        }
    }
}
