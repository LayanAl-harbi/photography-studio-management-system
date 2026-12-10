<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
class Availability extends Model {
 protected $table='availabilities';
 protected $fillable=['photographer_id','photographer_name','starts_at','ends_at','is_available'];
 protected $casts=['photographer_id'=>'integer','starts_at'=>'immutable_datetime','ends_at'=>'immutable_datetime','is_available'=>'boolean'];
 public function bookings(): HasMany { return $this->hasMany(Booking::class, 'availability_id'); }
}
