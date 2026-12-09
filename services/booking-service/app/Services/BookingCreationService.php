<?php
namespace App\Services;
use App\Models\Availability;use App\Models\Booking;use App\Models\PhotographyPackage;use Illuminate\Support\Facades\DB;use Illuminate\Validation\ValidationException;
class BookingCreationService
{
 public function create(int $clientId,int $packageId,int $availabilityId):Booking{return DB::transaction(function()use($clientId,$packageId,$availabilityId){$package=PhotographyPackage::where('is_active',true)->findOrFail($packageId);$slot=Availability::lockForUpdate()->findOrFail($availabilityId);$fits=$slot->ends_at->greaterThanOrEqualTo($slot->starts_at->addMinutes((int)$package->duration));$taken=Booking::where('availability_id',$slot->id)->exists();if(!$slot->is_available||$slot->starts_at->isPast()||!$fits||(int)$slot->photographer_id!==(int)$package->photographer_id||$taken){throw ValidationException::withMessages(['availability_id'=>'This time slot is no longer available. Please choose another slot.']);}$booking=Booking::create(['client_id'=>$clientId,'package_id'=>$package->id,'photographer_id'=>$package->photographer_id,'availability_id'=>$slot->id,'status'=>'pending']);$slot->update(['is_available'=>false]);return $booking;});}
}
