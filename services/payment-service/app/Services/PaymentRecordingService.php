<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentRecordingService
{
    public function record(array $data): Payment
    {
        try {
            return DB::transaction(function () use ($data): Payment {
                $record = Payment::query()->where('booking_id', (int) $data['booking_id'])
                    ->lockForUpdate()->first();

                if (!$record) {
                    if (($data['status'] ?? 'unpaid') === 'paid' && !isset($data['payment_date'])) {
                        $data['payment_date'] = now();
                    }
                    if (empty($data['transaction_id']) && ($data['status'] ?? 'unpaid') === 'paid') {
                        $data['transaction_id'] = 'AF-' . Str::upper(Str::random(12));
                    }

                    return Payment::query()->create($data);
                }

                $this->assertSameBookingPayment($record, $data);
                $desired = $data['status'] ?? 'unpaid';
                if (in_array($record->status, ['paid', 'refunded'], true) || $desired !== 'paid') {
                    return $record;
                }

                $record->update([
                    'payment_method' => $data['payment_method'],
                    'status' => 'paid',
                    'payment_date' => $data['payment_date'] ?? now(),
                    'transaction_id' => $data['transaction_id'] ?? ('AF-' . Str::upper(Str::random(12))),
                ]);

                return $record->fresh();
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Concurrent first attempts can both see no record. The unique key
            // chooses one winner; retry the loser against that canonical row.
            return $this->record($data);
        }
    }

    private function assertSameBookingPayment(Payment $record, array $data): void
    {
        abort_unless(
            (int) $record->client_id === (int) $data['client_id']
            && number_format((float) $record->amount, 2, '.', '') === number_format((float) $data['amount'], 2, '.', ''),
            403,
            'This booking payment does not match the verified checkout.'
        );
    }
}
