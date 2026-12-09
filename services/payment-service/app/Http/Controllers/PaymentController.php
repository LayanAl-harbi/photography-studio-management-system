<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentRecordingService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // GET /api/payments (Admin) - Get all payments
    public function index()
    {
        $payments = Payment::all();
        return response()->json($payments);
    }

    // POST /api/payments - Create a payment record
    public function store(Request $request)
    {
        if ($request->filled('booking_id')) {
            $request->validate([
                'booking_signature' => ['required', 'string', 'size:64'],
                'package_name' => ['required', 'string', 'max:255'],
                'booking_status' => ['required', 'in:pending'],
            ]);
        }
        $validated = $request->validate([
            'booking_id' => 'required|integer',
            'client_id' => 'required|integer',
            'amount' => 'required|numeric',
            'payment_method' => 'required|in:card,online',
            'status' => 'nullable|in:paid,unpaid,refunded',
            'payment_date' => 'nullable|date',
            'transaction_id' => 'nullable|string'
        ]);

        if ($request->filled('booking_id')) {
            $secret = (string) config('services.booking_checkout.secret');
            abort_if($secret === '', 503, 'Secure booking payment handoff is not configured.');
            $canonical = [
                (string) $validated['booking_id'], (string) $validated['client_id'],
                number_format((float) $validated['amount'], 2, '.', ''),
                (string) $request->input('package_name'), (string) $request->input('booking_status'),
            ];
            $expected = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), $secret);
            abort_unless(hash_equals($expected, $request->input('booking_signature')), 403, 'The booking payment details could not be verified.');
        }

        $payment = app(PaymentRecordingService::class)->record($validated);

        return response()->json([
            'message' => 'Payment created successfully',
            'payment' => $payment
        ], 201);
    }

    // GET /api/dashboard/stats - Get dashboard statistics
    public function getStats()
    {
        $totalRevenue = Payment::where('status', 'paid')->sum('amount');
        $totalPayments = Payment::count();
        $paidCount = Payment::where('status', 'paid')->count();
        $unpaidCount = Payment::where('status', 'unpaid')->count();

        return response()->json([
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalPayments,
            'paid_transactions' => $paidCount,
            'unpaid_transactions' => $unpaidCount,
        ]);
    }

    // GET /api/dashboard/summary - Get summary data
    public function getSummary()
    {
        // Fetch the 5 most recent payments for a quick dashboard summary
        $recentPayments = Payment::orderBy('created_at', 'desc')->take(5)->get();
        
        return response()->json([
            'recent_payments' => $recentPayments
        ]);
    }
}
