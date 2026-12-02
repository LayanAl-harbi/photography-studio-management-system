<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/** Reads photographer accounts from the Auth Service (admin token required). */
class AuthDirectory
{
    /** @return Collection|null  null = Auth Service unreachable / not allowed */
    public static function photographers(?string $token): ?Collection
    {
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        if ($authUrl === '' || !$token) {
            return null;
        }

        try {
            $res = Http::withToken($token)->acceptJson()->timeout(5)->get($authUrl . '/api/admin/photographers');
        } catch (ConnectionException $e) {
            return null;
        }

        return $res->successful() ? collect($res->json('photographers', [])) : null;
    }
}
