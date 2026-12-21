<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payments\RecordPaymentAction;
use App\Actions\Payments\UpdatePaymentAction;
use App\Filters\PaymentFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Payment\StorePaymentRequest;
use App\Http\Requests\Admin\Payment\UpdatePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Scopes\PaymentRoleScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $user = Auth::user();
        $baseQuery = Payment::with('invoice.student.user', 'invoice.fee');

        $payments = (new PaymentFilter($request))
            ->apply((new PaymentRoleScope)->apply($baseQuery, $user))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $paymentMethods = Payment::distinct()->pluck('payment_method');

        return view('admin.payments.index', compact('payments', 'paymentMethods'));
    }

    public function create(): View
    {
        $this->authorize('create', Payment::class);

        $user = Auth::user();
        $invoices = Invoice::with('student.user', 'fee', 'payments')
            ->whereHas('student.user', function ($q) use ($user): void {
                if ($user->role === 'university_admin') {
                    $q->where('university_id', $user->university_id);
                } elseif (in_array($user->role, ['department_admin', 'staff_admin'], true)) {
                    $q->where('department_id', $user->department_id);
                }
            })
            ->get()
            ->filter(fn (Invoice $invoice) => $invoice->remainingAmount() > 0);

        return view('admin.payments.create', compact('invoices'));
    }

    public function store(StorePaymentRequest $request, RecordPaymentAction $action): RedirectResponse
    {
        $this->authorize('create', Payment::class);

        $invoice = Invoice::with('student.user', 'fee')->findOrFail($request->invoice_id);

        $this->authorize('view', $invoice);

        try {
            $payment = $action->execute($request->validated());

            return redirect()->route('admin.payments.show', $payment)
                ->with('success', 'Payment recorded successfully.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to record payment: '.$e->getMessage())
                ->withInput();
        }
    }

    public function show(Payment $payment): View
    {
        $payment->load('invoice.student.user', 'invoice.fee', 'invoice.payments');

        $this->authorize('view', $payment);

        return view('admin.payments.show', compact('payment'));
    }

    public function edit(Payment $payment): View
    {
        $payment->load('invoice.student.user', 'invoice.fee', 'invoice.payments');

        $this->authorize('update', $payment);

        return view('admin.payments.edit', compact('payment'));
    }

    public function update(UpdatePaymentRequest $request, Payment $payment, UpdatePaymentAction $action): RedirectResponse
    {
        $payment->load('invoice.student.user');

        $this->authorize('update', $payment);

        try {
            $action->execute($payment, $request->validated());

            return redirect()->route('admin.payments.show', $payment)
                ->with('success', 'Payment updated successfully.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update payment: '.$e->getMessage())
                ->withInput();
        }
    }
}
