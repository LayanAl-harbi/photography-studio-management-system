<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class PaymentsIntegrationController extends Controller
{
    public function index(Request $request)
    {
        $paymentsUrl = rtrim((string) config('services.payment_service.url'), '/');

        if ($paymentsUrl === '') {
            return response()->json([
                'message' => __('ui.api.payment_unavailable'),
            ], 503);
        }

        try {
            $response = Http::withToken((string) $request->bearerToken())->acceptJson()
                ->connectTimeout(2)
                ->timeout(5)
                ->get($paymentsUrl . '/api/payments');
        } catch (ConnectionException $exception) {
            Log::warning('Payment Service connection failed.', ['service' => 'Payment', 'endpoint' => '/api/payments', 'error' => $exception->getMessage()]);
            return response()->json([
                'message' => __('ui.api.payment_unavailable'),
            ], 503);
        } catch (\Throwable $exception) {
            Log::error('Payment Service request failed.', ['service' => 'Payment', 'endpoint' => '/api/payments', 'error' => $exception->getMessage()]);
            return response()->json([
                'message' => __('ui.api.payment_failed'),
            ], 503);
        }

        if (!$response->successful()) {
            $status = $response->serverError() ? 503 : 502;
            Log::warning('Payment Service returned an error.', ['service' => 'Payment', 'endpoint' => '/api/payments', 'status' => $response->status(), 'error' => $response->json('message') ?? $response->body()]);

            return response()->json([
                'message' => $status === 503
                    ? __('ui.api.payment_unavailable')
                    : __('ui.api.payment_unexpected'),
            ], $status);
        }

        $payments = $response->json();

        if (
            !is_array($payments) ||
            !array_is_list($payments) ||
            array_filter($payments, fn ($payment) => !is_array($payment)) !== []
        ) {
            Log::warning('Payment Service returned an unexpected response format.', ['service' => 'Payment', 'endpoint' => '/api/payments', 'status' => $response->status()]);
            return response()->json([
                'message' => __('ui.api.payment_unexpected'),
            ], 502);
        }

        return response()->json($payments);
    }
}
