<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Lets the Blade pages reuse the API controllers (same rules, same RBAC).
 * The logged-in user comes from the Laravel session, never from browser JS.
 */
trait CallsApi
{
    /** @return array{0:int,1:array} [status, json] */
    protected function callApi(string $controller, string $method, array $input = [], string $verb = 'POST', array $args = [], array $files = []): array
    {
        $request = Request::create('/internal', $verb, $input, [], $files);
        $request->headers->set('Accept', 'application/json');
        if (session('token')) {
            $request->headers->set('Authorization', 'Bearer ' . session('token'));
        }
        $user = session('user');
        $request->attributes->set('auth_user', $user);
        $request->attributes->set('authenticated_user', $user);
        $request->attributes->set('authenticated_client', $user);
        $request->attributes->set('auth_token', session('token'));

        try {
            $response = app($controller)->{$method}($request, ...$args);
        } catch (ValidationException $e) {
            return [422, ['message' => collect($e->errors())->flatten()->first(), 'errors' => $e->errors()]];
        }

        return [$response->getStatusCode(), $response->getData(true)];
    }

    /** Redirect back with a success or error flash depending on the API status. */
    protected function flash(int $status, array $json, string $okMessage)
    {
        return back()->with($status < 300 ? 'success' : 'error', $status < 300 ? __($okMessage) : __($json['message'] ?? 'Something went wrong.'));
    }
}
