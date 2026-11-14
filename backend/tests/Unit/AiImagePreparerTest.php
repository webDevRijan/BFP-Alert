<?php

namespace Tests\Unit;

use App\Exceptions\AiModuleException;
use App\Models\ReportMedia;
use App\Services\AiImagePreparer;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiImagePreparerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.report_media_disk' => 'local']);
        Storage::fake('local');
    }

    public function test_it_converts_supported_formats_to_bounded_jpeg_streams(): void
    {
        $formats = [
            ['jpeg', 'image/jpeg'],
            ['png', 'image/png'],
            ['webp', 'image/webp'],
        ];

        foreach ($formats as [$format, $mime]) {
            $path = "report-media/original-{$format}";
            $original = $this->createImage($format, 640, 480);

            Storage::disk('local')->put($path, $original);

            $media = new ReportMedia([
                'path' => $path,
                'media_type' => 'image',
                'mime_type' => $mime,
            ]);

            $media->setAttribute('id', 42);

            $prepared = app(AiImagePreparer::class)->prepare($media);

            try {
                $this->assertSame('report-image-42.jpg', $prepared['filename']);
                $this->assertSame('image/jpeg', $prepared['mime_type']);
                $this->assertLessThanOrEqual(
                    768 * 1024,
                    $prepared['size_bytes'],
                );

                $jpeg = stream_get_contents($prepared['stream']);
                $info = getimagesizefromstring($jpeg);

                $this->assertIsArray($info);
                $this->assertSame('image/jpeg', $info['mime']);
                $this->assertSame(640, $info[0]);
                $this->assertSame(480, $info[1]);

                $this->assertSame(
                    $original,
                    Storage::disk('local')->get($path),
                    'Original report evidence must remain unchanged.',
                );
            } finally {
                if (is_resource($prepared['stream'])) {
                    fclose($prepared['stream']);
                }
            }
        }
    }

    public function test_it_accepts_small_images_without_upscaling(): void
    {
        $path = 'report-media/small-image.jpg';
        $original = $this->createImage('jpeg', 120, 80);

        Storage::disk('local')->put($path, $original);

        $media = new ReportMedia([
            'path' => $path,
            'media_type' => 'image',
            'mime_type' => 'image/jpeg',
        ]);

        $media->setAttribute('id', 43);

        $prepared = app(AiImagePreparer::class)->prepare($media);

        try {
            $this->assertSame(120, $prepared['width']);
            $this->assertSame(80, $prepared['height']);
            $this->assertLessThanOrEqual(768 * 1024, $prepared['size_bytes']);
        } finally {
            if (is_resource($prepared['stream'])) {
                fclose($prepared['stream']);
            }
        }
    }

    public function test_it_rejects_missing_evidence_files(): void
    {
        $media = $this->media('report-media/missing-image.jpg', 44);

        $this->assertPreparationFails($media, 'evidence_missing');
    }

    public function test_it_rejects_evidence_streams_that_cannot_be_opened(): void
    {
        $path = 'report-media/unreadable-image.jpg';
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->with($path)->andReturnTrue();
        $disk->shouldReceive('readStream')->once()->with($path)->andReturn(false);
        Storage::shouldReceive('disk')->twice()->with('local')->andReturn($disk);

        $this->assertPreparationFails(
            $this->media($path, 45),
            'evidence_unreadable',
        );
    }

    public function test_it_rejects_source_files_over_25_mib_without_changing_them(): void
    {
        $path = 'report-media/oversized-source.jpg';
        $original = str_repeat('x', 25 * 1024 * 1024 + 1);
        Storage::disk('local')->put($path, $original);
        $media = $this->media($path, 46);

        $this->assertPreparationFails(
            $media,
            'source_image_too_large',
            $path,
            $original,
        );
    }

    public function test_it_rejects_images_over_20_megapixels_without_changing_them(): void
    {
        $path = 'report-media/oversized-dimensions.png';
        $original = $this->pngHeader(5000, 4001);
        Storage::disk('local')->put($path, $original);

        $this->assertPreparationFails(
            $this->media($path, 47),
            'image_dimensions_exceeded',
            $path,
            $original,
        );
    }

    public function test_it_rejects_images_below_minimum_dimensions_without_changing_them(): void
    {
        $path = 'report-media/too-small-image.jpg';
        $original = $this->createImage('jpeg', 15, 32);
        Storage::disk('local')->put($path, $original);

        $this->assertPreparationFails(
            $this->media($path, 48, 'image/jpeg'),
            'image_dimensions_exceeded',
            $path,
            $original,
        );
    }

    public function test_it_rejects_malformed_image_content_without_changing_it(): void
    {
        $path = 'report-media/invalid-image.jpg';
        $original = 'This is not a valid image.';

        Storage::disk('local')->put($path, $original);

        $this->assertPreparationFails(
            $this->media($path, 49, 'image/jpeg'),
            'unsupported_image',
            $path,
            $original,
        );
    }

    public function test_it_rejects_unsupported_image_formats_without_changing_them(): void
    {
        $path = 'report-media/unsupported-image.gif';
        $original = base64_decode(
            'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7',
            true,
        );
        $this->assertIsString($original);
        Storage::disk('local')->put($path, $original);

        $this->assertPreparationFails(
            $this->media($path, 50, 'image/gif'),
            'unsupported_image',
            $path,
            $original,
        );
    }

    private function assertPreparationFails(
        ReportMedia $media,
        string $expectedCode,
        ?string $path = null,
        ?string $original = null,
    ): void {
        try {
            app(AiImagePreparer::class)->prepare($media);
            $this->fail("Expected image preparation error [{$expectedCode}].");
        } catch (AiModuleException $exception) {
            $this->assertSame($expectedCode, $exception->errorCode);
        }

        if ($path !== null && $original !== null) {
            $this->assertSame($original, Storage::disk('local')->get($path));
        }
    }

    private function media(
        string $path,
        int $id,
        string $mimeType = 'image/jpeg',
    ): ReportMedia {
        $media = new ReportMedia([
            'path' => $path,
            'media_type' => 'image',
            'mime_type' => $mimeType,
        ]);
        $media->setAttribute('id', $id);

        return $media;
    }

    private function pngHeader(int $width, int $height): string
    {
        $header = pack('NNC5', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            .pack('N', strlen($header))
            .'IHDR'
            .$header
            .pack('N', crc32('IHDR'.$header));
    }

    private function createImage(
        string $format,
        int $width,
        int $height,
    ): string {
        $image = imagecreatetruecolor($width, $height);

        $background = imagecolorallocate($image, 35, 45, 55);
        $foreground = imagecolorallocate($image, 240, 100, 20);

        imagefill($image, 0, 0, $background);
        imagefilledellipse(
            $image,
            (int) ($width / 2),
            (int) ($height / 2),
            (int) ($width / 2),
            (int) ($height / 2),
            $foreground,
        );

        ob_start();

        try {
            $encoded = match ($format) {
                'jpeg' => imagejpeg($image, null, 90),
                'png' => imagepng($image),
                'webp' => imagewebp($image, null, 85),
                default => false,
            };

            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }

        $this->assertTrue($encoded);
        $this->assertIsString($contents);

        return $contents;
    }
}