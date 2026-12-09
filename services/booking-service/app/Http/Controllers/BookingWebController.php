<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\PhotographyPackage;
use App\Models\Availability;
use App\Models\Booking;
use App\Services\BookingCreationService;
use Illuminate\Validation\ValidationException;

class BookingWebController extends Controller
{
    private function token(Request $request): string
    {
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Sign in through your client profile before booking.');
        return $token;
    }

    private function verifyClient(Request $request): array
    {
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($auth === '', 503, 'Authentication Service is not configured.');
        try { $response = Http::withToken($this->token($request))->acceptJson()->timeout(5)->get($auth.'/api/user'); }
        catch (ConnectionException) { abort(503, 'Authentication Service is unavailable.'); }
        if ($response->status() === 401) { $request->session()->forget(['auth_token','auth_user_id']); abort(401, 'Your session expired. Please sign in again.'); }
        abort_unless($response->successful() && $response->json('role') === 'client' && $response->json('is_active'), 403, 'Only active clients can book sessions.');
        $request->session()->put(['auth_user_id'=>(int)$response->json('id'),'auth_user_name'=>(string)$response->json('name')]);
        return $response->json();
    }


    public function logout(Request $request){$token=$request->session()->get('auth_token');if($token){$auth=rtrim((string)config('services.auth_service.url'),'/');try{Http::withToken($token)->acceptJson()->timeout(5)->post($auth.'/api/logout');}catch(ConnectionException){}}$request->session()->invalidate();$request->session()->regenerateToken();return redirect()->away(rtrim((string)config('services.auth_service.url'),'/').'/login');}

    public function continueHome(Request $request){$token=$this->token($request);$this->verifyClient($request);$auth=rtrim((string)config('services.auth_service.url'),'/');try{$issue=Http::withToken($token)->acceptJson()->timeout(5)->post($auth.'/api/profile-handoff',['audience'=>'payments']);}catch(ConnectionException){abort(503,'Authentication Service is unavailable.');}abort_unless($issue->successful()&&is_string($issue->json('code')),503,'Could not continue to home securely.');return response()->view('booking.handoff-payment',['target'=>rtrim((string)config('services.payment_service.url'),'/').'/auth/session-handoff','code'=>$issue->json('code'),'context'=>[]]);}

    public function packages(Request $request)
    {
        $packages = PhotographyPackage::where('is_active', true)->orderBy('name')->get()->toArray();
        $isClient = false; $canBook = false;
        if ($request->session()->has('auth_token')) {
            try { $this->verifyClient($request); $isClient = true; $canBook = (bool)$request->session()->get('booking_intent', false); }
            catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { if ($e->getStatusCode() === 401) $request->session()->forget(['auth_token','auth_user_id','auth_user_name']); else if ($e->getStatusCode() !== 403) throw $e; }
        }
        return view('booking.packages', ['packages'=>is_array($packages)?$packages:[], 'isClient'=>$isClient, 'canBook'=>$canBook]);
    }

    public function slots(Request $request, int $packageId)
    {
        $this->verifyClient($request);
        abort_unless((bool)$request->session()->get('booking_intent', false),403,'Start booking from Book a Session on your profile.');
        $packageModel=PhotographyPackage::where('is_active',true)->findOrFail($packageId);
        $package=$packageModel->toArray();
        abort_unless(!empty($package['photographer_id']),503,'Package photographer information is missing.');
        $slotModels=Availability::where('photographer_id',$package['photographer_id'])->where('is_available',true)->where('starts_at','>',now())->whereNotIn('id',Booking::select('availability_id'))->orderBy('starts_at')->get();
        $slots=$slotModels->filter(fn($slot)=>$slot->ends_at->greaterThanOrEqualTo($slot->starts_at->addMinutes((int)$package['duration'])))->map(fn($slot)=>$slot->toArray())->values()->all();
        $photographerName=null;
        $profiles=rtrim((string)config('services.profiles_reviews.url'),'/');
        if($profiles){try{$p=Http::acceptJson()->timeout(5)->get($profiles.'/api/photographers/'.$package['photographer_id'].'/profile');if($p->successful())$photographerName=$p->json('photographer.name');}catch(ConnectionException){}}
        $request->session()->put('package_'.$packageId, $package); $request->session()->put('slots_'.$packageId, $slots);
        return view('booking.slots',['package'=>$package,'slots'=>$slots,'photographerName'=>$photographerName]);
    }

    public function create(Request $request)
    {
        $user=$this->verifyClient($request);
        $data=$request->validate(['package_id'=>['required','integer','min:1'],'availability_id'=>['required','integer','min:1']]);
        $package=$request->session()->get('package_'.$data['package_id']);
        $slot=collect($request->session()->get('slots_'.$data['package_id'],[]))->first(fn($item)=>(int)($item['id']??0)===(int)$data['availability_id']);
        abort_unless(is_array($package) && is_array($slot), 422, 'Your selected package or time expired. Please choose an available slot again.');
        try { $created=app(BookingCreationService::class)->create((int)$user['id'],(int)$data['package_id'],(int)$data['availability_id']); }
        catch (ValidationException $e) { return redirect()->route('booking.slots',$data['package_id'])->with('booking_error',collect($e->errors())->flatten()->first() ?: 'That time slot is no longer available. Choose another slot.'); }
        $booking=$created->toArray();
        $startsAt=$slot['starts_at'];
        $profiles=rtrim((string)config('services.profiles_reviews.url'),'/'); $photographer='';
        if($profiles){try{$p=Http::acceptJson()->timeout(5)->get($profiles.'/api/photographers/'.($package['photographer_id']??0).'/profile');if($p->successful())$photographer=$p->json('photographer.name','');}catch(ConnectionException){}}
        $context=['booking_id'=>(string)$booking['id'],'client_id'=>(string)$user['id'],'client_name'=>(string)($user['name']??''),'amount'=>number_format((float)$package['price'],2,'.',''),'package_name'=>(string)$package['name'],'photographer_name'=>(string)$photographer,'starts_at'=>(string)$startsAt,'booking_status'=>(string)($booking['status']??'pending'),'package_id'=>(string)$package['id'],'package_image_url'=>(string)($package['image_url']??'')];
        $secret=(string)config('services.payment_service.booking_checkout_secret'); abort_if($secret==='',503,'Secure checkout is not configured.');
        $context['signature']=hash_hmac('sha256',json_encode(array_values($context),JSON_UNESCAPED_UNICODE),$secret);
        $auth=rtrim((string)config('services.auth_service.url'),'/');
        try{$issued=Http::withToken($request->session()->get('auth_token'))->acceptJson()->timeout(5)->post($auth.'/api/profile-handoff',['audience'=>'payments']);}catch(ConnectionException){abort(503,'Authentication Service is unavailable.');}
        abort_unless($issued->successful()&&is_string($issued->json('code')),503,'Unable to securely continue to Payment Service.');
        return response()->view('booking.handoff-payment',['target'=>rtrim((string)config('services.payment_service.url'),'/').'/auth/handoff','code'=>$issued->json('code'),'context'=>$context]);
    }
}
