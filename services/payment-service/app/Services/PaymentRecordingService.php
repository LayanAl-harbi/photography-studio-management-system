<?php
namespace App\Services;
use App\Models\Payment;use Illuminate\Support\Facades\DB;use Illuminate\Support\Str;
class PaymentRecordingService
{
 public function record(array $data):Payment{return DB::transaction(function()use($data){$record=Payment::where('booking_id',(int)$data['booking_id'])->lockForUpdate()->first();if(!$record){if(($data['status']??'unpaid')==='paid'&&!isset($data['payment_date']))$data['payment_date']=now();if(empty($data['transaction_id'])&&($data['status']??'unpaid')==='paid')$data['transaction_id']='AF-'.Str::upper(Str::random(12));return Payment::create($data);}
 if((int)$record->client_id!==(int)$data['client_id']||number_format((float)$record->amount,2,'.','')!==number_format((float)$data['amount'],2,'.',''))abort(403,'This booking payment does not match the verified checkout.');
 $desired=$data['status']??'unpaid';if($record->status==='paid'||$record->status==='refunded')return $record;if($desired==='paid'){$record->update(['payment_method'=>$data['payment_method'],'status'=>'paid','payment_date'=>$data['payment_date']??now(),'transaction_id'=>$data['transaction_id']??('AF-'.Str::upper(Str::random(12)))]);return $record->fresh();}return $record;
 });}
}
