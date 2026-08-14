<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class NotificationDevice extends Model{use HasFactory;protected $fillable=['user_id','fcm_token','device_name','browser','platform','permission','last_used_at','revoked_at'];protected $hidden=['fcm_token'];protected function casts():array{return['last_used_at'=>'datetime','revoked_at'=>'datetime'];}public function user():BelongsTo{return $this->belongsTo(User::class);}}
