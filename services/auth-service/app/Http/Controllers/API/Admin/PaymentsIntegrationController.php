<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PaymentsIntegrationController extends Controller
{
    public function index()
    {
        $paymentsUrl = rtrim((string) config('services.payment_service.url'), '/');

        if ($paymentsUrl === '') {
            return response()->json([
                'message' => 'Payment service is unavailable.',
            ], 503);
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(2)
                ->timeout(5)
                ->get($paymentsUrl . '/api/payments');
        } catch (ConnectionException $exception) {
            return response()->json([
                'message' => 'Payment service is unavailable.',
            ], 503);
        } catch (\Throwable $exception) {
            return response()->json([
                'message' => 'Payment service request failed.',
            ], 503);
        }

        if (!$response->successful()) {
            $status = $response->serverError() ? 503 : 502;

            return response()->json([
                'message' => $status === 503
                    ? 'Payment service is unavailable.'
                    : 'Payment service returned an unexpected response.',
            ], $status);
        }

        $payments = $response->json();

        if (
            !is_array($payments) ||
            !array_is_list($payments) ||
            array_filter($payments, fn ($payment) => !is_array($payment)) !== []
        ) {
            return response()->json([
                'message' => 'Payment service returned an unexpected response.',
            ], 502);
        }

        return response()->json($payments);
    }
}
