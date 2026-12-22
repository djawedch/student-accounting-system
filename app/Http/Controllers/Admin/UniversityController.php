<?php

namespace App\Http\Controllers\Admin;

use App\Filters\UniversityFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\University\StoreUniversityRequest;
use App\Http\Requests\Admin\University\UpdateUniversityRequest;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UniversityController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', University::class);

        $universities = (new UniversityFilter($request))
            ->apply(University::query()->withCount('departments'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.universities.index', compact('universities'));
    }

    public function create(): View
    {
        $this->authorize('create', University::class);

        return view('admin.universities.create');
    }

    public function store(StoreUniversityRequest $request): RedirectResponse
    {
        $this->authorize('create', University::class);

        University::create($request->validated());

        return redirect()->route('admin.universities.index')
            ->with('success', 'University created successfully.');
    }

    public function show(University $university): View
    {
        $this->authorize('view', $university);

        $university->load('departments');

        return view('admin.universities.show', compact('university'));
    }

    public function edit(University $university): View
    {
        $this->authorize('update', $university);

        return view('admin.universities.edit', compact('university'));
    }

    public function update(UpdateUniversityRequest $request, University $university): RedirectResponse
    {
        $this->authorize('update', $university);

        $university->update($request->validated());

        return redirect()->route('admin.universities.index')
            ->with('success', 'University updated successfully.');
    }

    public function destroy(University $university): RedirectResponse
    {
        $this->authorize('delete', $university);

        if ($university->departments()->exists()) {
            return redirect()->route('admin.universities.index')
                ->with('error', 'Cannot delete university because it has associated departments.');
        }

        $university->delete();

        return redirect()->route('admin.universities.index')
            ->with('success', 'University deleted successfully.');
    }
}
