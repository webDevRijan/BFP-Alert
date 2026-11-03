<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class AnnouncementMediaStorage
{
    /**
     * Disk used for newly uploaded announcement images.
     */
    public function writeDisk(): string
    {
        return (string) config(
            'filesystems.announcement_media_disk',
            'public'
        );
    }

    /**
     * Find the disk containing an announcement image.
     *
     * Check the configured disk first, then fall back to the
     * public disk for images uploaded before the R2 migration.
     */
    public function diskFor(string $path): ?string
    {
        $preferredDisk = $this->writeDisk();

        if (Storage::disk($preferredDisk)->exists($path)) {
            return $preferredDisk;
        }

        if (
            $preferredDisk !== 'public'
            && Storage::disk('public')->exists($path)
        ) {
            return 'public';
        }

        return null;
    }

    /**
     * Generate the public URL for an announcement image.
     */
    public function url(string $path): ?string
    {
        $disk = $this->diskFor($path);

        if ($disk === null) {
            return null;
        }

        return Storage::disk($disk)->url($path);
    }

    /**
     * Delete an announcement image from the disk containing it.
     */
    public function delete(string $path): void
    {
        $disk = $this->diskFor($path);

        if ($disk !== null) {
            Storage::disk($disk)->delete($path);
        }
    }
}