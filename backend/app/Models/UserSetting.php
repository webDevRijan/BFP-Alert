<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'theme',
        'language',
        'larger_text',
        'reduced_motion',
        'compact_layout',
        'email_notifications',
        'push_notifications',
        'sms_notifications',
        'announcement_notifications',
        'safety_reminders',
        'report_status_notifications',
        'nearby_incident_notifications',
        'nearby_alert_radius_m',
        'share_location_on_report',
        'use_current_location_while_open',
        'saved_barangay',
        'assignment_notifications',
        'escalation_notifications',
        'status_reminder_notifications',
        'critical_alert_sound',
        'show_assigned_incidents_first',
        'default_incident_sort',
        'default_map_view',
    ];

    protected function casts(): array
    {
        return [
            'larger_text' => 'boolean',
            'reduced_motion' => 'boolean',
            'compact_layout' => 'boolean',
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'announcement_notifications' => 'boolean',
            'safety_reminders' => 'boolean',
            'report_status_notifications' => 'boolean',
            'nearby_incident_notifications' => 'boolean',
            'nearby_alert_radius_m' => 'integer',
            'share_location_on_report' => 'boolean',
            'use_current_location_while_open' => 'boolean',
            'assignment_notifications' => 'boolean',
            'escalation_notifications' => 'boolean',
            'status_reminder_notifications' => 'boolean',
            'critical_alert_sound' => 'boolean',
            'show_assigned_incidents_first' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
