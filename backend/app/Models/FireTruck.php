<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FireTruck extends Model
{
    protected $fillable = ['station_id','unit_code','name','type','status','water_capacity_liters','last_inspected_at','notes','is_active'];
    protected function casts(): array { return ['last_inspected_at'=>'datetime','is_active'=>'boolean']; }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
}
