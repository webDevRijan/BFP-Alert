<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DispatchRecommendation extends Model
{
    protected $fillable = ['incident_id','station_id','score','distance_km','estimated_eta_minutes','factors','readiness_snapshot','advisor_version','generated_at','generated_by'];
    protected function casts(): array { return ['score'=>'float','distance_km'=>'float','factors'=>'array','readiness_snapshot'=>'array','generated_at'=>'datetime']; }
    public function incident(): BelongsTo { return $this->belongsTo(Incident::class); }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
}
