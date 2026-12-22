<?php

namespace App\Http\Controllers\Admin;

use App\Filters\ScholarshipFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Scholarship\StoreScholarshipRequest;
use App\Http\Requests\Admin\Scholarship\UpdateScholarshipRequest;
use App\Models\Scholarship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Scholarship::class);

        $scholarships = (new ScholarshipFilter($request))
            ->apply(Scholarship::query())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.scholarships.index', compact('scholarships'));
    }

    public function create(): View
    {
        $this->authorize('create', Scholarship::class);

        return view('admin.scholarships.create');
    }

    public function store(StoreScholarshipRequest $request): RedirectResponse
    {
        $this->authorize('create', Scholarship::class);

        Scholarship::create($request->validated());

        return redirect()->route('admin.scholarships.index')
            ->with('success', 'Scholarship created successfully.');
    }

    public function show(Scholarship $scholarship): View
    {
        $this->authorize('view', $scholarship);

        $scholarship->load('scholarshipAwards.student.user');

        return view('admin.scholarships.show', compact('scholarship'));
    }

    public function edit(Scholarship $scholarship): View
    {
        $this->authorize('update', $scholarship);

        return view('admin.scholarships.edit', compact('scholarship'));
    }

    public function update(UpdateScholarshipRequest $request, Scholarship $scholarship): RedirectResponse
    {
        $this->authorize('update', $scholarship);

        $scholarship->update($request->validated());

        return redirect()->route('admin.scholarships.index')
            ->with('success', 'Scholarship updated successfully.');
    }

    public function destroy(Scholarship $scholarship): RedirectResponse
    {
        $this->authorize('delete', $scholarship);

        if ($scholarship->scholarshipAwards()->exists()) {
            return redirect()->route('admin.scholarships.index')
                ->with('error', 'Cannot delete scholarship because it has been awarded to students.');
        }

        $scholarship->delete();

        return redirect()->route('admin.scholarships.index')
            ->with('success', 'Scholarship deleted successfully.');
    }
}
