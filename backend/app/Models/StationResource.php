<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class StationResource extends Model
{
    protected $fillable = ['station_id','category','name','quantity_total','quantity_available','condition_status','notes'];
    protected function casts(): array { return ['quantity_total'=>'integer','quantity_available'=>'integer']; }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
}
