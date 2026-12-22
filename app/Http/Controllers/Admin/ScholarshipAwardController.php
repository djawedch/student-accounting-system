<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Scholarships\GrantScholarshipAwardAction;
use App\Actions\Scholarships\UpdateScholarshipAwardAction;
use App\Filters\ScholarshipAwardFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScholarshipAward\StoreScholarshipAwardRequest;
use App\Http\Requests\Admin\ScholarshipAward\UpdateScholarshipAwardRequest;
use App\Models\Scholarship;
use App\Models\ScholarshipAward;
use App\Models\Student;
use App\Models\University;
use App\Scopes\ScholarshipAwardRoleScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ScholarshipAwardController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ScholarshipAward::class);

        $user = Auth::user();
        $baseQuery = ScholarshipAward::with('student.user', 'scholarship');

        $awards = (new ScholarshipAwardFilter($request))
            ->apply((new ScholarshipAwardRoleScope)->apply($baseQuery, $user))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = ['awarded', 'paid', 'cancelled'];

        return view('admin.scholarship-awards.index', compact('awards', 'statuses'));
    }

    public function create(): View
    {
        $this->authorize('create', ScholarshipAward::class);

        $user = Auth::user();

        $universities = match ($user->role) {
            'super_admin' => University::with('departments')->orderBy('name')->get(),
            default => University::with('departments')->where('id', $user->university_id)->get(),
        };

        $scholarships = Scholarship::orderBy('name')->get();

        return view('admin.scholarship-awards.create', compact('universities', 'scholarships'));
    }

    public function store(StoreScholarshipAwardRequest $request, GrantScholarshipAwardAction $action): RedirectResponse
    {
        $this->authorize('create', ScholarshipAward::class);

        $validated = $request->validated();

        try {
            $result = $action->execute(
                $validated['student_ids'],
                $validated['scholarship_ids'],
                [
                    'grant_date' => $validated['grant_date'],
                    'end_date' => $validated['end_date'] ?? null,
                    'reference' => $validated['reference'] ?? null,
                ]
            );

            return redirect()->route('admin.scholarship-awards.index')
                ->with('success', "{$result['created']} scholarship award(s) created successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to create awards: '.$e->getMessage())
                ->withInput();
        }
    }

    public function show(ScholarshipAward $award): View
    {
        $award->load('student.user', 'scholarship');

        $this->authorize('view', $award);

        return view('admin.scholarship-awards.show', compact('award'));
    }

    public function edit(ScholarshipAward $award): View
    {
        $award->load('student.user');

        $this->authorize('update', $award);

        $user = Auth::user();

        $students = match ($user->role) {
            'super_admin' => Student::with('user')->get(),
            'university_admin' => Student::whereHas('user', fn ($q) => $q->where('university_id', $user->university_id))->with('user')->get(),
            'department_admin', 'staff_admin' => Student::whereHas('user', fn ($q) => $q->where('department_id', $user->department_id))->with('user')->get(),
            default => collect(),
        };

        $scholarships = Scholarship::orderBy('name')->get();

        return view('admin.scholarship-awards.edit', compact('award', 'students', 'scholarships'));
    }

    public function update(UpdateScholarshipAwardRequest $request, ScholarshipAward $award, UpdateScholarshipAwardAction $action): RedirectResponse
    {
        $award->load('student.user');

        $this->authorize('update', $award);

        $action->execute($award, $request->validated());

        return redirect()->route('admin.scholarship-awards.index')
            ->with('success', 'Scholarship award updated successfully.');
    }
}
