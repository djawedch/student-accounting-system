<?php

namespace App\Actions\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPaymentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $invoice = Invoice::with('fee')
                ->lockForUpdate()
                ->findOrFail($data['invoice_id']);

            if ($invoice->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'invoice_id' => 'Cannot record a payment for a cancelled invoice.',
                ]);
            }

            $remaining = $invoice->remainingAmount();
            $amount = round((float) $data['amount'], 2);

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => "Payment amount ({$amount}) cannot exceed the remaining invoice balance ({$remaining}).",
                ]);
            }

            $payment = Payment::create($data);

            $invoice->status = $invoice->recalculateStatus();
            $invoice->save();

            return $payment;
        });
    }
}
