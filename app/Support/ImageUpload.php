<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUpload
{
    /**
     * Resolve the stored image URL from an uploaded file, removal flag, or fallback.
     */
    public static function resolve(Request $request, string $directory, ?string $currentUrl = null): ?string
    {
        if ($request->hasFile('image')) {
            self::deleteLocalIfOwned($currentUrl);
            $path = $request->file('image')->store('uploads/'.trim($directory, '/'), 'public');

            return '/storage/'.$path;
        }

        if ($request->boolean('remove_image')) {
            self::deleteLocalIfOwned($currentUrl);

            return null;
        }

        if ($request->filled('image_url')) {
            return (string) $request->input('image_url');
        }

        return $currentUrl;
    }

    /**
     * Delete a previously uploaded local image if it lives inside our uploads folder.
     */
    public static function deleteLocalIfOwned(?string $url): void
    {
        if (! $url || ! Str::startsWith($url, '/storage/uploads/')) {
            return;
        }

        $relativePath = Str::after($url, '/storage/');
        if ($relativePath !== '' && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
