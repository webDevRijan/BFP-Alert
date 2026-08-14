<?php

namespace App\Http\Controllers;

use App\Models\ReportMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportMediaController extends Controller
{
    public function show(Request $request, ReportMedia $media): StreamedResponse
    {
        $media->loadMissing('report');
        $report = $media->report;
        $user = $request->user();

        $allowed = $user
            && (
                $user->isBfpOperationalUser()
                || $report->reporter_user_id === $user->id
            );

        abort_unless($allowed, 403);
        abort_unless(Storage::disk('local')->exists($media->path), 404);

        return Storage::disk('local')->response(
            $media->path,
            $media->original_name ?: basename($media->path),
            [
                'Content-Type' => $media->mime_type ?: 'application/octet-stream',
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=300',
            ],
        );
    }
}
