<?php

namespace App\Http\Requests\Admin\Payment;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin'])) {
            return false;
        }

        if ($this->invoice_id) {
            $invoice = Invoice::with('student.user')->find($this->invoice_id);
            $studentUser = $invoice?->student?->user;

            if ($studentUser) {
                if ($user->role === 'university_admin' && $studentUser->university_id !== $user->university_id) {
                    return false;
                }

                if ($user->hasRole(['department_admin', 'staff_admin']) && $studentUser->department_id !== $user->department_id) {
                    return false;
                }
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank_transfer,ccp'],
            'reference' => ['nullable', 'string', 'max:255'],
            'payment_date' => ['required', 'date'],
        ];
    }
}
