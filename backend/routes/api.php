<?php

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AiAssessmentController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupRequestController;
use App\Http\Controllers\BarangayController;
use App\Http\Controllers\BfpCommunicationController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\FireSosController;
use App\Http\Controllers\FireHeatmapController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentRecordsController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\NotificationDeviceController;
use App\Http\Controllers\OperationalDirectoryController;
use App\Http\Controllers\OperationalSettingsController;
use App\Http\Controllers\PublicReportController;
use App\Http\Controllers\ReportMediaController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\StationOperationsController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\UserNotificationController;
use App\Http\Controllers\UserSettingsController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/bfp-login', [AuthController::class, 'bfpLogin']);
Route::post('/auth/social/exchange', [SocialAuthController::class, 'exchange'])
    ->middleware('throttle:10,1');

Route::post('/chatbot/message', [ChatbotController::class, 'message'])
    ->middleware('throttle:20,1');

Route::get('/announcements', [AnnouncementController::class, 'index']);

// Public reporting and verified incident awareness.
Route::post('/reports', [PublicReportController::class, 'store'])->middleware('throttle:5,10');
Route::get('/public/incidents', [PublicReportController::class, 'incidents']);
Route::get('/public/incidents/{incident}', [PublicReportController::class, 'showIncident']);

// Explicitly enabled, limited-scope Fire SOS pass for a trusted browser.
// Never accepts a normal login token as device authentication.
Route::get('/public/fire-sos/device/setup', [FireSosController::class, 'deviceSetup'])->middleware('throttle:30,1');
Route::post('/public/fire-sos/device/send', [FireSosController::class, 'deviceStore'])->middleware('throttle:3,10');
Route::delete('/public/fire-sos/device', [FireSosController::class, 'revokeDevice'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    // Account routes available to every registered role.
    Route::get('/auth/user', [AuthController::class, 'user']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/my-login-history', [LogController::class, 'myLoginHistory']);

    // Secure report evidence; only the owning citizen or BFP operational users can access it.
    Route::get('/report-media/{media}', [ReportMediaController::class, 'show']);

    // Database-backed in-app notifications.
    Route::get('/notifications', [UserNotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [UserNotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [UserNotificationController::class, 'markAllRead']);

    // Temporary Firebase push self-test. Authenticated, disabled by default,
    // restricted to one configured user, and limited to one request per minute.

    // Notification device management for all authenticated roles.
    Route::get('/notification-devices', [NotificationDeviceController::class, 'index']);
    Route::post('/notification-devices', [NotificationDeviceController::class, 'store']);
    Route::delete('/notification-devices/current', [NotificationDeviceController::class, 'revokeCurrentByToken']);

    // Personal preferences and account-security actions for all authenticated roles.
    Route::get('/settings/me', [UserSettingsController::class, 'show']);
    Route::put('/settings/me', [UserSettingsController::class, 'update']);
    Route::delete('/settings/me', [UserSettingsController::class, 'reset']);
    Route::get('/settings/runtime', [UserSettingsController::class, 'runtime']);
    Route::post('/settings/sign-out-other-devices', [UserSettingsController::class, 'signOutOtherDevices']);
    Route::get('/settings/export', [UserSettingsController::class, 'export']);

    // Citizens can request or cancel deletion of their own account.
    Route::middleware('role:citizen')->group(function () {
        Route::get('/settings/account-deletion-request', [UserSettingsController::class, 'deletionStatus']);
        Route::post('/settings/account-deletion-request', [UserSettingsController::class, 'requestDeletion']);
        Route::delete('/settings/account-deletion-request', [UserSettingsController::class, 'cancelDeletion']);
    });

    // Fire SOS is separate from the detailed report verification workflow.
    Route::middleware('role:citizen')->group(function () {
        Route::get('/citizen/fire-sos/setup', [FireSosController::class, 'setup']);
        Route::put('/citizen/fire-sos/setup', [FireSosController::class, 'saveSetup']);
        Route::post('/citizen/fire-sos/device', [FireSosController::class, 'enrollDevice'])->middleware('throttle:5,10');
        Route::get('/citizen/fire-sos', [FireSosController::class, 'mine']);
        Route::post('/citizen/fire-sos', [FireSosController::class, 'store'])->middleware('throttle:10,10');
    });

    Route::prefix('admin')->middleware('role:municipal_bfp_administrator,provincial_operations_admin,provincial_bfp_administrator')->group(function () {
        Route::get('/emergency-alerts', [FireSosController::class, 'index']);
        Route::post('/emergency-alerts/{fireSosAlert}/claim', [FireSosController::class, 'claim'])->middleware('throttle:15,1');
        Route::post('/emergency-alerts/{fireSosAlert}/release-claim', [FireSosController::class, 'releaseClaim'])->middleware('throttle:15,1');
        Route::patch('/emergency-alerts/{fireSosAlert}/status', [FireSosController::class, 'changeStatus']);
    });

    // Only provincial verification staff may bridge SOS into normal report review.
    Route::post('/admin/emergency-alerts/{fireSosAlert}/queue-for-verification', [FireSosController::class, 'queueForVerification'])
        ->middleware('role:provincial_operations_admin,provincial_bfp_administrator')
        ->middleware('throttle:10,1');

    // Citizen report submission, drafts, tracking, and verified incident viewing.
    Route::middleware('role:citizen')->group(function () {
        Route::get('/citizen/fire-heatmap', [FireHeatmapController::class, 'citizen'])->middleware('throttle:30,1');
        Route::get('/citizen/dashboard', [CitizenReportController::class, 'dashboard']);
        Route::get('/citizen/reports', [CitizenReportController::class, 'index']);
        Route::post('/citizen/reports', [CitizenReportController::class, 'store'])->middleware('throttle:10,10');
        Route::get('/citizen/reports/{report}', [CitizenReportController::class, 'show']);
        Route::post('/citizen/reports/{report}', [CitizenReportController::class, 'update']);
        Route::post('/citizen/reports/{report}/submit', [CitizenReportController::class, 'submitDraft']);
        Route::delete('/citizen/reports/{report}', [CitizenReportController::class, 'destroy']);
        Route::get('/citizen/incidents/{incident}', [IncidentController::class, 'citizenShow']);
    });

    // Citizen-only interactions.
    Route::middleware('role:citizen')->group(function () {
        Route::post('/announcements/{announcement}/comment', [AnnouncementController::class, 'addComment']);
        Route::post('/announcements/{announcement}/like', [AnnouncementController::class, 'like']);
        Route::delete('/announcements/{announcement}/like', [AnnouncementController::class, 'unlike']);
    });

    // Every operational BFP role may view the common operational picture.
    Route::prefix('admin')->middleware('role:bfp_personnel,municipal_bfp_administrator,provincial_operations_admin,provincial_bfp_administrator')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin']);
        Route::get('/analytics', [AnalyticsController::class, 'index']);
        Route::get('/records', [IncidentRecordsController::class, 'index']);
        Route::get('/records/export', [IncidentRecordsController::class, 'export']);
        Route::get('/records/{incident}', [IncidentRecordsController::class, 'show']);
        Route::get('/reports', [AdminReportController::class, 'index']);
        Route::get('/ai-assessments', [AiAssessmentController::class, 'index']);
        Route::get('/ai-assessments/health', [AiAssessmentController::class, 'health']);
        Route::get('/ai-assessments/{assessment}', [AiAssessmentController::class, 'show']);
        Route::get('/reports/{report}', [AdminReportController::class, 'show']);
        Route::get('/reports/{report}/ai-assessment', [AiAssessmentController::class, 'showForReport']);
        Route::get('/incidents', [IncidentController::class, 'adminIndex']);
        Route::get('/incidents/{incident}', [IncidentController::class, 'adminShow']);
        Route::patch('/incidents/{incident}/status', [IncidentController::class, 'updateStatus']);
        Route::get('/directory/stations', [OperationalDirectoryController::class, 'stations']);
        Route::get('/directory/personnel', [OperationalDirectoryController::class, 'personnel']);
        Route::get('/operations/stations', [StationOperationsController::class, 'index']);
        Route::get('/operations/stations/{station}/personnel', [StationOperationsController::class, 'personnel']);
        Route::get('/operations/stations/{station}/trucks', [StationOperationsController::class, 'trucks']);
        Route::get('/operations/stations/{station}/resources', [StationOperationsController::class, 'resources']);
        Route::get('/communications/threads', [BfpCommunicationController::class, 'threads']);
        Route::get('/communications/incidents/{incident}/messages', [BfpCommunicationController::class, 'messages']);
        Route::post('/communications/incidents/{incident}/messages', [BfpCommunicationController::class, 'send']);
    });

    Route::prefix('admin')->middleware('role:municipal_bfp_administrator,provincial_operations_admin,provincial_bfp_administrator,bfp_administrator')->group(function () {
        Route::get('/fire-heatmap', [FireHeatmapController::class, 'admin'])->middleware('throttle:30,1');
    });

    // Report decisions belong only to Provincial Operations and its supervisor.
    Route::prefix('admin')->middleware('role:municipal_bfp_administrator,provincial_operations_admin,provincial_bfp_administrator')->group(function () {
        Route::post('/reports/manual', [AdminReportController::class, 'storeManual']);
        Route::post('/reports/{report}/ai-assessment/reanalyze', [AiAssessmentController::class, 'reanalyze']);
        Route::post('/reports/{report}/start-review', [AdminReportController::class, 'startReview']);
        Route::post('/reports/{report}/release-review', [AdminReportController::class, 'releaseReview']);
        Route::post('/reports/{report}/request-information', [AdminReportController::class, 'requestInformation']);
        Route::post('/reports/{report}/reject', [AdminReportController::class, 'reject']);
        Route::post('/reports/{report}/verify', [AdminReportController::class, 'verify']);
        Route::post('/reports/{report}/attach', [AdminReportController::class, 'attach']);

        Route::get('/dispatch', [DispatchController::class, 'index']);
        Route::get('/dispatch/{incident}', [DispatchController::class, 'show']);
        Route::post('/dispatch/{incident}/claim', [DispatchController::class, 'claim']);
        Route::post('/dispatch/{incident}/release', [DispatchController::class, 'release']);
        Route::post('/dispatch/{incident}/recommendations', [DispatchController::class, 'recommend']);
        Route::post('/dispatch/{incident}/stations', [DispatchController::class, 'assignStations']);
    });

    Route::prefix('admin')->middleware('role:municipal_bfp_administrator,provincial_operations_admin,provincial_bfp_administrator')->group(function () {
        Route::post('/reports/{report}/verify-external', [AdminReportController::class, 'verifyExternal']);
    });

    Route::prefix('admin')->middleware('role:municipal_bfp_administrator,provincial_bfp_administrator')->group(function () {
        Route::get('/backup-requests', [BackupRequestController::class, 'index']);
        Route::post('/backup-requests', [BackupRequestController::class, 'store']);
        Route::post('/backup-requests/{backupRequest}/approve', [BackupRequestController::class, 'approve']);
        Route::post('/backup-requests/{backupRequest}/reject', [BackupRequestController::class, 'reject']);
    });

    // Provincial supervisors can explicitly take over stale or emergency work
    // and maintain province-wide barangay coverage master data.
    Route::prefix('admin')->middleware('role:provincial_bfp_administrator')->group(function () {
        Route::post('/reports/{report}/take-over-review', [AdminReportController::class, 'takeOverReview']);
        Route::post('/dispatch/{incident}/take-over', [DispatchController::class, 'takeOver']);
        Route::post('/operations/stations', [StationOperationsController::class, 'store']);
        Route::put('/operations/stations/{station}', [StationOperationsController::class, 'update']);

        Route::get('/barangays', [BarangayController::class, 'index']);
        Route::post('/barangays', [BarangayController::class, 'store']);
        Route::put('/barangays/{barangay}', [BarangayController::class, 'update']);
        Route::patch('/barangays/{barangay}/toggle-active', [BarangayController::class, 'toggleActive']);
        Route::delete('/barangays/{barangay}', [BarangayController::class, 'destroy']);
    });
    // Municipal administrators accept station dispatches and compose the team.
    Route::prefix('admin')->middleware('role:municipal_bfp_administrator,provincial_bfp_administrator')->group(function () {
        Route::get('/station-assignments', [StationOperationsController::class, 'assignments']);
        Route::post('/station-assignments/{assignment}/accept', [DispatchController::class, 'acceptStation']);
        Route::post('/station-assignments/{assignment}/decline', [DispatchController::class, 'declineStation']);
        Route::post('/station-assignments/{assignment}/compose-response', [DispatchController::class, 'composeResponse']);
        Route::post('/operations/stations/{station}/personnel', [StationOperationsController::class, 'storePersonnel']);
        Route::put('/operations/stations/{station}/personnel/{personnel}', [StationOperationsController::class, 'updatePersonnel']);
        Route::post('/operations/stations/{station}/trucks', [StationOperationsController::class, 'storeTruck']);
        Route::put('/operations/stations/{station}/trucks/{truck}', [StationOperationsController::class, 'updateTruck']);
        Route::put('/operations/stations/{station}/resources', [StationOperationsController::class, 'upsertResource']);
    });

    // Municipal administrators publish and manage their own announcements;
    // Provincial BFP administrators retain province-wide management.
    Route::prefix('admin')
        ->middleware('role:municipal_bfp_administrator,bfp_administrator,provincial_bfp_administrator')
        ->group(function () {
            Route::get('/announcements', [AnnouncementController::class, 'adminIndex']);
            Route::post('/announcements', [AnnouncementController::class, 'store']);
            Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update']);
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']);
            Route::patch('/announcements/{announcement}/toggle', [AnnouncementController::class, 'toggleStatus']);
            Route::post('/announcements/{announcement}/comments/{comment}/reply', [AnnouncementController::class, 'adminReply']);
            Route::post('/announcements/{announcement}/comments/{comment}/like', [AnnouncementController::class, 'adminLikeComment']);
            Route::delete('/announcements/{announcement}/comments/{comment}/like', [AnnouncementController::class, 'adminUnlikeComment']);
        });

    // Account administration remains role-scoped inside the controller.
    Route::prefix('admin')
        ->middleware('role:municipal_bfp_administrator,provincial_bfp_administrator,system_administrator')
        ->group(function () {
            Route::get('/users', [UserManagementController::class, 'index']);
            Route::post('/users', [UserManagementController::class, 'store']);
            Route::get('/users/{user}', [UserManagementController::class, 'show']);
            Route::put('/users/{user}', [UserManagementController::class, 'update']);
            Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive']);

            Route::get('/logs', [LogController::class, 'index']);
        });

    // Only the provincial supervisor controls province-wide operational defaults.
    Route::prefix('admin')
        ->middleware('role:provincial_bfp_administrator')
        ->group(function () {
            Route::get('/operational-settings', [OperationalSettingsController::class, 'show']);
            Route::put('/operational-settings', [OperationalSettingsController::class, 'update']);
            Route::delete('/operational-settings', [OperationalSettingsController::class, 'reset']);
        });

    // Only the optional technical system administrator controls global settings.
    Route::prefix('admin')
        ->middleware('role:system_administrator')
        ->group(function () {
            Route::get('/system-settings', [SystemSettingsController::class, 'show']);
            Route::put('/system-settings', [SystemSettingsController::class, 'update']);
            Route::delete('/system-settings', [SystemSettingsController::class, 'reset']);
        });
});
