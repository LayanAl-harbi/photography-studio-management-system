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

    /** Confirm that an admin-selected client exists and is active in Auth Service. */
    public static function activeClient(?string $token, int $clientId): ?array
    {
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        if ($authUrl === '' || !$token) {
            return null;
        }

        try {
            $res = Http::withToken($token)->acceptJson()->timeout(5)->get($authUrl . '/api/admin/users');
        } catch (ConnectionException $e) {
            return null;
        }

        if (!$res->successful()) {
            return null;
        }

        $users = collect($res->json('users', []));
        $client = $users->first(
            fn ($user) => (int) ($user['id'] ?? 0) === $clientId
                && ($user['role'] ?? null) === 'client'
                && (bool) ($user['is_active'] ?? false)
        );

        return $client ?: [];
    }

}
