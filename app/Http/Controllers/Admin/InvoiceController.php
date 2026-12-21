<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Invoices\BulkGenerateInvoicesAction;
use App\Filters\InvoiceFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Admin\Invoice\UpdateInvoiceRequest;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\University;
use App\Scopes\InvoiceRoleScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $user = Auth::user();
        $baseQuery = Invoice::with('student.user', 'fee.department');

        $invoices = (new InvoiceFilter($request))
            ->apply((new InvoiceRoleScope)->apply($baseQuery, $user))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = ['unpaid', 'paid', 'overdue', 'cancelled'];

        return view('admin.invoices.index', compact('invoices', 'statuses'));
    }

    public function create(): View
    {
        $this->authorize('create', Invoice::class);

        $user = Auth::user();

        $universities = match ($user->role) {
            'super_admin' => University::with('departments')->orderBy('name')->get(),
            'university_admin', 'department_admin', 'staff_admin' => University::with('departments')->where('id', $user->university_id)->get(),
            default => collect(),
        };

        $fees = match ($user->role) {
            'super_admin' => Fee::with('department')->orderBy('name')->get(),
            'university_admin' => Fee::whereHas('department', fn ($q) => $q->where('university_id', $user->university_id))->with('department')->orderBy('name')->get(),
            'department_admin', 'staff_admin' => Fee::where('department_id', $user->department_id)->with('department')->orderBy('name')->get(),
            default => collect(),
        };

        $universitiesData = $universities->map(fn (University $u) => [
            'id' => $u->id,
            'departments' => $u->departments->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
            ]),
        ]);

        $feesData = $fees->map(fn (Fee $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'amount' => $f->amount,
            'department_id' => $f->department_id,
        ]);

        return view('admin.invoices.create', compact('universities', 'fees', 'universitiesData', 'feesData'));
    }

    public function store(StoreInvoiceRequest $request, BulkGenerateInvoicesAction $action): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        $validated = $request->validated();

        try {
            $result = $action->execute(
                $validated['student_ids'],
                $validated['fee_ids'],
                $validated['issued_date'],
                $validated['due_date']
            );

            $message = "{$result['created']} invoice(s) generated successfully.";
            if ($result['skipped'] > 0) {
                $message .= " {$result['skipped']} duplicate(s) skipped.";
            }

            return redirect()->route('admin.invoices.index')
                ->with('success', $message);
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to generate invoices: '.$e->getMessage())
                ->withInput();
        }
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load('student.user', 'fee.department', 'payments');

        $this->authorize('view', $invoice);

        return view('admin.invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice): View
    {
        $invoice->load('student.user', 'fee', 'payments');

        $this->authorize('update', $invoice);

        return view('admin.invoices.edit', compact('invoice'));
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice->load('student.user');

        $this->authorize('update', $invoice);

        $invoice->update($request->validated());

        return redirect()->route('admin.invoices.show', $invoice)
            ->with('success', 'Invoice updated successfully.');
    }
}
