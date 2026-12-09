<?php
namespace App\Http\Controllers;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
class AuthHandoffController extends Controller
{
 public function receive(Request $request){$v=$request->validate(['code'=>['required','string','size:64','regex:/^[A-Za-z0-9]+$/'],'intent'=>['sometimes','in:book,browse']]);$url=rtrim((string)config('services.auth_service.url'),'/');$secret=(string)config('services.auth_service.profile_handoff_secret');abort_if($url===''||$secret==='',503,'Secure login handoff is not configured.');try{$r=Http::withHeaders(['X-Profile-Handoff-Secret'=>$secret])->acceptJson()->timeout(5)->post($url.'/api/profile-handoff/redeem',['code'=>$v['code'],'audience'=>($v['intent']??'book')==='browse'?'booking_browse':'booking']);}catch(ConnectionException){abort(503,'Authentication Service is unavailable.');}abort_unless($r->successful(),401,'This sign-in handoff expired. Return to your profile and try again.');$token=$r->json('token');$id=$r->json('user_id');abort_unless(is_string($token)&&$token!==''&&$r->json('role')==='client'&&$id,401,'Invalid sign-in handoff.');try{$u=Http::withToken($token)->acceptJson()->timeout(5)->get($url.'/api/user');}catch(ConnectionException){abort(503,'Authentication Service is unavailable.');}abort_unless($u->successful()&&(int)$u->json('id')===(int)$id&&$u->json('role')==='client'&&$u->json('is_active'),403,'This account cannot book sessions.');$request->session()->regenerate();$request->session()->put(['auth_token'=>$token,'auth_user_id'=>(int)$id,'auth_user_name'=>(string)$u->json('name'),'booking_intent'=>($v['intent']??'book')==='book']);return redirect()->route('booking.packages');}
}
