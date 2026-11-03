<?php

namespace App\Http\Controllers;

use App\Models\ReportMedia;
use App\Services\ReportMediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportMediaController extends Controller
{
    public function show(
        Request $request,
        ReportMedia $media,
        ReportMediaStorage $mediaStorage,
    ): StreamedResponse {
        $media->loadMissing('report');
        $report = $media->report;
        $user = $request->user();

        $allowed = $user
            && $report
            && (
                $user->isBfpOperationalUser()
                || $report->reporter_user_id === $user->id
            );

        abort_unless($allowed, 403);

        $disk = $mediaStorage->diskFor($media->path);

        abort_unless($disk !== null, 404);

        return Storage::disk($disk)->response(
            $media->path,
            $media->original_name ?: basename($media->path),
            [
                'Content-Type' => $media->mime_type ?: 'application/octet-stream',
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }
}