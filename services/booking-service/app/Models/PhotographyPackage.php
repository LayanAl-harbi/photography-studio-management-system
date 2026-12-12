<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
class PhotographyPackage extends Model { protected $table='packages'; protected $fillable=['name','description','price','duration','image_url','photographer_id','is_active']; protected $casts=['price'=>'decimal:2','duration'=>'integer','photographer_id'=>'integer','is_active'=>'boolean']; public function bookings(): HasMany { return $this->hasMany(Booking::class, 'package_id'); } public function availabilities(): HasMany { return $this->hasMany(Availability::class, 'package_id'); } }
