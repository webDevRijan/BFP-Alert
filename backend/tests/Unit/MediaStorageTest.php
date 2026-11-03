<?php

namespace Tests\Unit;

use App\Services\AnnouncementMediaStorage;
use App\Services\ReportMediaStorage;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    public function test_report_media_prefers_configured_r2_disk(): void
    {
        config(['filesystems.report_media_disk' => 'r2_report_media']);

        Storage::fake('r2_report_media');
        Storage::fake('local');

        Storage::disk('r2_report_media')->put(
            'report-media/evidence.jpg',
            'R2 evidence'
        );

        $storage = app(ReportMediaStorage::class);

        $this->assertSame(
            'r2_report_media',
            $storage->diskFor('report-media/evidence.jpg')
        );
    }

    public function test_report_media_falls_back_to_legacy_local_disk(): void
    {
        config(['filesystems.report_media_disk' => 'r2_report_media']);

        Storage::fake('r2_report_media');
        Storage::fake('local');

        Storage::disk('local')->put(
            'report-media/legacy-evidence.jpg',
            'Local evidence'
        );

        $storage = app(ReportMediaStorage::class);

        $this->assertSame(
            'local',
            $storage->diskFor('report-media/legacy-evidence.jpg')
        );
    }

    public function test_announcement_media_prefers_configured_r2_disk(): void
    {
        config([
            'filesystems.announcement_media_disk' => 'r2_announcements',
        ]);

        Storage::fake('r2_announcements');
        Storage::fake('public');

        Storage::disk('r2_announcements')->put(
            'announcements/notice.jpg',
            'R2 announcement'
        );

        $storage = app(AnnouncementMediaStorage::class);

        $this->assertSame(
            'r2_announcements',
            $storage->diskFor('announcements/notice.jpg')
        );
    }

    public function test_announcement_media_falls_back_to_legacy_public_disk(): void
    {
        config([
            'filesystems.announcement_media_disk' => 'r2_announcements',
        ]);

        Storage::fake('r2_announcements');
        Storage::fake('public');

        Storage::disk('public')->put(
            'announcements/legacy-notice.jpg',
            'Local announcement'
        );

        $storage = app(AnnouncementMediaStorage::class);

        $this->assertSame(
            'public',
            $storage->diskFor('announcements/legacy-notice.jpg')
        );
    }
}