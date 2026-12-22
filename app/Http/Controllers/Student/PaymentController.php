<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('student.invoices.payments.invoice.fee');

        if (! $user->student) {
            abort(404, 'Student profile not found.');
        }

        $payments = $user->student->invoices
            ->pluck('payments')
            ->flatten()
            ->sortByDesc('payment_date');

        return view('student.payments.index', compact('payments'));
    }

    public function show(Payment $payment): View
    {
        $user = Auth::user()->load('student.invoices');

        if (! $user->student) {
            abort(404, 'Student profile not found.');
        }

        if (! $user->student->invoices->pluck('id')->contains($payment->invoice_id)) {
            abort(403);
        }

        $payment->load('invoice.fee', 'invoice.student.user', 'invoice.payments');

        return view('student.payments.show', compact('payment'));
    }
}
