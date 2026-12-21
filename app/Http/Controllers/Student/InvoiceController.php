<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('student.invoices.fee', 'student.invoices.payments');

        if (! $user->student) {
            abort(404, 'Student profile not found.');
        }

        $invoices = $user->student->invoices->sortByDesc('created_at');

        return view('student.invoices.index', compact('invoices'));
    }

    public function show(Invoice $invoice): View
    {
        $user = Auth::user()->load('student');

        if (! $user->student || $invoice->student_id !== $user->student->id) {
            abort(403);
        }

        $invoice->load('fee.department', 'student.user', 'payments');

        return view('student.invoices.show', compact('invoice'));
    }
}
