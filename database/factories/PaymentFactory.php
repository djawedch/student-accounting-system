<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $invoice = Invoice::with('fee')->inRandomOrder()->first() ?? Invoice::factory()->create();
        $feeAmount = max(100.0, (float) $invoice->fee->amount);
        $minAmount = min(1000.0, $feeAmount);

        return [
            'invoice_id' => $invoice->id,
            'payment_method' => fake()->randomElement(['cash', 'bank_transfer', 'ccp']),
            'amount' => fake()->randomFloat(2, $minAmount, $feeAmount),
            'reference' => fake()->optional()->uuid(),
            'payment_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
