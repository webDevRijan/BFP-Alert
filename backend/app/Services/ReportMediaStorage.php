<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class ReportMediaStorage
{
    /**
     * Disk used for newly uploaded report evidence.
     */
    public function writeDisk(): string
    {
        return (string) config('filesystems.report_media_disk', 'local');
    }

    /**
     * Find the disk containing a report-media file.
     *
     * Check the configured disk first, then fall back to local storage
     * for files uploaded before the R2 migration.
     */
    public function diskFor(string $path): ?string
    {
        $preferredDisk = $this->writeDisk();

        if (Storage::disk($preferredDisk)->exists($path)) {
            return $preferredDisk;
        }

        if (
            $preferredDisk !== 'local'
            && Storage::disk('local')->exists($path)
        ) {
            return 'local';
        }

        return null;
    }
}