<?php

namespace App\Services;

use App\Exceptions\AiModuleException;
use App\Models\ReportMedia;
use Illuminate\Support\Facades\Storage;

class AiImagePreparer
{
    private const MAX_SOURCE_BYTES = 25 * 1024 * 1024;
    private const MAX_OUTPUT_BYTES = 768 * 1024;
    private const MAX_DIMENSION = 1280;
    private const MAX_SOURCE_PIXELS = 20_000_000;

    /**
     * Prepare a temporary JPEG stream for AI analysis.
     *
     * Original report evidence is never modified.
     *
     * @return array{stream: resource, filename: string, mime_type: string, size_bytes: int, width: int, height: int}
     */
    public function prepare(ReportMedia $media): array
    {
        $disk = app(ReportMediaStorage::class)->diskFor($media->path);

        if ($disk === null) {
            throw new AiModuleException(
                "Evidence file #{$media->id} is missing from private storage.",
                'evidence_missing',
                422,
            );
        }

        $input = Storage::disk($disk)->readStream($media->path);

        if (!is_resource($input)) {
            throw new AiModuleException(
                "Evidence file #{$media->id} could not be opened.",
                'evidence_unreadable',
                422,
            );
        }

        try {
            $contents = stream_get_contents($input, self::MAX_SOURCE_BYTES + 1);
        } finally {
            fclose($input);
        }

        if (!is_string($contents) || $contents === '') {
            throw new AiModuleException(
                "Evidence file #{$media->id} is empty or unreadable.",
                'evidence_unreadable',
                422,
            );
        }
        if (strlen($contents) > self::MAX_SOURCE_BYTES) {
            throw new AiModuleException(
                "Evidence file #{$media->id} exceeds the 25 MiB source limit.",
                'source_image_too_large',
                422,
            );
        }

        $info = @getimagesizefromstring($contents);
        $mime = $info['mime'] ?? null;

        if (!in_array($mime, [
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true)) {
            throw new AiModuleException(
                "Evidence file #{$media->id} is not a supported image.",
                'unsupported_image',
                422,
            );
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if (
            $width < 16
            || $height < 16
            || ($width * $height) > self::MAX_SOURCE_PIXELS
        ) {
            throw new AiModuleException(
                "Evidence file #{$media->id} exceeds the AI image dimension limits.",
                'image_dimensions_exceeded',
                422,
            );
        }

        $source = @imagecreatefromstring($contents);
        unset($contents);

        if ($source === false) {
            throw new AiModuleException(
                "Evidence file #{$media->id} could not be decoded.",
                'invalid_image',
                422,
            );
        }

        try {
            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $initialDimension = min(
                self::MAX_DIMENSION,
                max($sourceWidth, $sourceHeight),
            );

            for (
                $dimension = $initialDimension;
                $dimension >= 16;
                $dimension = (int) floor($dimension * 0.85)
            ) {
                $scale = min(
                    1,
                    $dimension / max($sourceWidth, $sourceHeight),
                );

                $targetWidth = max(
                    16,
                    (int) round($sourceWidth * $scale),
                );

                $targetHeight = max(
                    16,
                    (int) round($sourceHeight * $scale),
                );

                $canvas = imagecreatetruecolor(
                    $targetWidth,
                    $targetHeight,
                );

                if ($canvas === false) {
                    throw new AiModuleException(
                        'Unable to allocate memory for AI image preparation.',
                        'image_processing_failed',
                        500,
                    );
                }

                $background = imagecolorallocate($canvas, 255, 255, 255);
                imagefill($canvas, 0, 0, $background);

                $resampled = imagecopyresampled(
                    $canvas,
                    $source,
                    0,
                    0,
                    0,
                    0,
                    $targetWidth,
                    $targetHeight,
                    $sourceWidth,
                    $sourceHeight,
                );

                if (!$resampled) {
                    imagedestroy($canvas);

                    throw new AiModuleException(
                        'Unable to resize report evidence for AI analysis.',
                        'image_processing_failed',
                        500,
                    );
                }

                foreach ([85, 78, 70, 62, 54, 46, 38] as $quality) {
                    ob_start();
                    $encoded = @imagejpeg($canvas, null, $quality);
                    $jpeg = ob_get_clean();

                    if (
                        $encoded
                        && is_string($jpeg)
                        && strlen($jpeg) <= self::MAX_OUTPUT_BYTES
                    ) {
                        $output = fopen('php://temp', 'w+b');

                        if (!is_resource($output)) {
                            imagedestroy($canvas);

                            throw new AiModuleException(
                                'Unable to create temporary AI image storage.',
                                'image_processing_failed',
                                500,
                            );
                        }

                        $written = fwrite($output, $jpeg);

                        if ($written !== strlen($jpeg)) {
                            fclose($output);
                            imagedestroy($canvas);

                            throw new AiModuleException(
                                'Unable to prepare the complete AI image.',
                                'image_processing_failed',
                                500,
                            );
                        }

                        rewind($output);
                        imagedestroy($canvas);

                        return [
                            'stream' => $output,
                            'filename' => "report-image-{$media->id}.jpg",
                            'mime_type' => 'image/jpeg',
                            'size_bytes' => strlen($jpeg),
                            'width' => $targetWidth,
                            'height' => $targetHeight,
                        ];
                    }

                    if (is_string($jpeg)) {
                        unset($jpeg);
                    }
                }

                imagedestroy($canvas);
            }
        } finally {
            imagedestroy($source);
        }

        throw new AiModuleException(
            "Evidence file #{$media->id} could not be compressed below the AI image size limit.",
            'image_compression_failed',
            422,
        );
    }
}