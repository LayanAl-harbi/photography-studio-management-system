<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
class Booking extends Model {
 protected $fillable=['client_id','package_id','photographer_id','availability_id','status'];
 protected $casts=['client_id'=>'integer','package_id'=>'integer','photographer_id'=>'integer','availability_id'=>'integer'];
 public function package(): BelongsTo { return $this->belongsTo(PhotographyPackage::class, 'package_id'); }
 public function availability(): BelongsTo { return $this->belongsTo(Availability::class, 'availability_id'); }
}
