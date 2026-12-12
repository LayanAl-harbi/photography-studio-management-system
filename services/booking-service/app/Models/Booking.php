<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
class Booking extends Model {
 public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'failed'];
 public const TRANSITIONS = [
  'pending' => ['confirmed', 'cancelled', 'failed'],
  'confirmed' => ['completed', 'cancelled'],
  'completed' => [],
  'cancelled' => [],
  'failed' => [],
 ];
 protected $fillable=['client_id','package_id','photographer_id','availability_id','starts_at','ends_at','duration_hours','price','status','expires_at'];
 protected $casts=['client_id'=>'integer','package_id'=>'integer','photographer_id'=>'integer','availability_id'=>'integer','starts_at'=>'immutable_datetime','ends_at'=>'immutable_datetime','duration_hours'=>'integer','price'=>'decimal:2','expires_at'=>'immutable_datetime'];
 public function package(): BelongsTo { return $this->belongsTo(PhotographyPackage::class, 'package_id'); }
 public function availability(): BelongsTo { return $this->belongsTo(Availability::class, 'availability_id'); }
}
