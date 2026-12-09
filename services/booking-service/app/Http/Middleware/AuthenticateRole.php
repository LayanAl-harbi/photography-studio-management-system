<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
class AuthenticateRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $token=$request->bearerToken(); abort_unless($token,401,'Authentication required.');
        $url=rtrim((string)config('services.auth_service.url'),'/'); abort_if($url==='',503,'Authentication Service is not configured.');
        try{$response=Http::withToken($token)->acceptJson()->timeout(5)->get($url.'/api/user');}catch(ConnectionException){abort(503,'Authentication Service is unavailable.');}
        if($response->status()===401)abort(401,'Your session has expired. Please sign in again.'); abort_unless($response->successful(),503,'Unable to verify your account.'); $user=$response->json();
        abort_unless(is_array($user)&&($user['role']??null)===$role&&($user['is_active']??false),403,'Your account cannot perform this action.');
        $request->attributes->set('authenticated_user',$user); return $next($request);
    }
}
