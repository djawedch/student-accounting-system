<?php

namespace App\Actions\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdatePaymentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data): Payment {
            $invoice = Invoice::with('fee')
                ->lockForUpdate()
                ->findOrFail($payment->invoice_id);

            $otherPaymentsTotal = round(
                (float) $invoice->payments()->where('id', '!=', $payment->id)->sum('amount'),
                2
            );
            $feeAmount = (float) ($invoice->fee?->amount ?? 0);
            $maxAllowed = max(0.0, round($feeAmount - $otherPaymentsTotal, 2));
            $newAmount = round((float) $data['amount'], 2);

            if ($newAmount > $maxAllowed) {
                throw ValidationException::withMessages([
                    'amount' => "Updated payment amount ({$newAmount}) cannot exceed the maximum allowed balance ({$maxAllowed}).",
                ]);
            }

            $payment->update($data);

            $invoice->status = $invoice->recalculateStatus();
            $invoice->save();

            return $payment->fresh(['invoice.fee']);
        });
    }
}