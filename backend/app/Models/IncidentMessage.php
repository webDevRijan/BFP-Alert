<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class IncidentMessage extends Model
{
    protected $fillable = ['incident_id','sender_id','message','sender_name_snapshot','sender_role_snapshot','sender_rank_snapshot','sender_position_snapshot','sender_station_id_snapshot','is_system_message'];
    protected function casts(): array { return ['is_system_message'=>'boolean']; }
    public function incident(): BelongsTo { return $this->belongsTo(Incident::class); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }
}
