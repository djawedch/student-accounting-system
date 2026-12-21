<?php

namespace App\Http\Controllers\Admin;

use App\Filters\FeeFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Fee\StoreFeeRequest;
use App\Http\Requests\Admin\Fee\UpdateFeeRequest;
use App\Models\Department;
use App\Models\Fee;
use App\Scopes\FeeRoleScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Fee::class);

        $user = Auth::user();
        $baseQuery = Fee::with('department.university')->latest();

        $fees = (new FeeFilter($request))
            ->apply((new FeeRoleScope)->apply($baseQuery, $user))
            ->paginate(10)
            ->withQueryString();

        return view('admin.fees.index', compact('fees'));
    }

    public function create(): View
    {
        $this->authorize('createAny', Fee::class);

        $user = Auth::user();

        $departments = match ($user->role) {
            'super_admin' => Department::orderBy('name')->get(),
            'university_admin' => Department::where('university_id', $user->university_id)->orderBy('name')->get(),
            'department_admin', 'staff_admin' => Department::where('id', $user->department_id)->orderBy('name')->get(),
            default => collect(),
        };

        return view('admin.fees.create', compact('departments'));
    }

    public function store(StoreFeeRequest $request): RedirectResponse
    {
        $department = Department::findOrFail($request->department_id);

        $this->authorize('create', [Fee::class, $department]);

        Fee::create($request->validated());

        return redirect()->route('admin.fees.index')
            ->with('success', 'Fee created successfully.');
    }

    public function show(Fee $fee): View
    {
        $this->authorize('view', $fee);

        $fee->load('department.university');

        return view('admin.fees.show', compact('fee'));
    }

    public function edit(Fee $fee): View
    {
        $this->authorize('update', $fee);

        $user = Auth::user();

        $departments = match ($user->role) {
            'super_admin' => Department::with('university')->orderBy('name')->get(),
            'university_admin' => Department::with('university')->where('university_id', $user->university_id)->orderBy('name')->get(),
            'department_admin', 'staff_admin' => Department::with('university')->where('id', $user->department_id)->orderBy('name')->get(),
            default => collect(),
        };

        return view('admin.fees.edit', compact('fee', 'departments'));
    }

    public function update(UpdateFeeRequest $request, Fee $fee): RedirectResponse
    {
        $fee->load('department');

        $this->authorize('update', $fee);

        $fee->update($request->validated());

        return redirect()->route('admin.fees.index')
            ->with('success', 'Fee updated successfully.');
    }

    public function destroy(Fee $fee): RedirectResponse
    {
        $fee->load('department');

        $this->authorize('delete', $fee);

        if ($fee->invoices()->exists()) {
            return redirect()->route('admin.fees.index')
                ->with('error', 'Cannot delete fee because it has associated invoices.');
        }

        $feeName = $fee->name;
        $fee->delete();

        return redirect()->route('admin.fees.index')
            ->with('success', "Fee '{$feeName}' deleted successfully.");
    }
}
