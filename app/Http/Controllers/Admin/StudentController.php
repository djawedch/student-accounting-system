<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Students\CreateStudentAction;
use App\Actions\Students\UpdateStudentAction;
use App\Filters\StudentFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Student\StoreStudentRequest;
use App\Http\Requests\Admin\Student\UpdateStudentRequest;
use App\Models\Department;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Scopes\UserRoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Student::class);

        $user = Auth::user();
        $baseQuery = User::where('role', 'student')->with('student', 'university', 'department');

        $students = (new StudentFilter($request))
            ->apply((new UserRoleScope)->apply($baseQuery, $user))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $studySystems = ['LMD', 'Classic'];

        return view('admin.students.index', compact('students', 'studySystems'));
    }

    public function create(): View
    {
        $this->authorize('create', Student::class);

        $user = Auth::user();

        $universities = match ($user->role) {
            'super_admin' => University::orderBy('name')->get(),
            'university_admin', 'department_admin', 'staff_admin' => University::where('id', $user->university_id)->get(),
            default => collect(),
        };

        $departments = match ($user->role) {
            'super_admin' => Department::with('university')->orderBy('name')->get(),
            'university_admin' => Department::with('university')->where('university_id', $user->university_id)->orderBy('name')->get(),
            'department_admin', 'staff_admin' => Department::with('university')->where('id', $user->department_id)->orderBy('name')->get(),
            default => collect(),
        };

        return view('admin.students.create', compact('universities', 'departments'));
    }

    public function store(StoreStudentRequest $request, CreateStudentAction $action): RedirectResponse
    {
        $this->authorize('create', Student::class);

        $validated = $request->validated();
        $validated['is_active'] = $request->has('is_active');

        try {
            $action->execute($validated);

            return redirect()->route('admin.students.index')
                ->with('success', 'Student created successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to create student. Please try again.')->withInput();
        }
    }

    public function show(User $student): View
    {
        $this->authorize('view', $student);

        $student->load('student', 'department.university');

        return view('admin.students.show', compact('student'));
    }

    public function edit(User $student): View
    {
        $this->authorize('update', $student);

        $student->load('student');
        $user = Auth::user();

        $universities = match ($user->role) {
            'super_admin' => University::orderBy('name')->get(),
            'university_admin', 'department_admin', 'staff_admin' => University::where('id', $user->university_id)->get(),
            default => collect(),
        };

        $departments = match ($user->role) {
            'super_admin' => Department::with('university')->orderBy('name')->get(),
            'university_admin' => Department::with('university')->where('university_id', $user->university_id)->orderBy('name')->get(),
            'department_admin', 'staff_admin' => Department::with('university')->where('id', $user->department_id)->orderBy('name')->get(),
            default => collect(),
        };

        return view('admin.students.edit', compact('student', 'universities', 'departments'));
    }

    public function update(UpdateStudentRequest $request, User $student, UpdateStudentAction $action): RedirectResponse
    {
        $this->authorize('update', $student);

        if ($student->role !== 'student') {
            abort(404, 'Student not found.');
        }

        $validated = $request->validated();
        $validated['is_active'] = $request->has('is_active');

        try {
            $action->execute($student, $validated);

            return redirect()->route('admin.students.index')
                ->with('success', 'Student updated successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update student. Please try again.')->withInput();
        }
    }

    public function toggleStatus(User $student): RedirectResponse
    {
        $this->authorize('toggleStatus', $student);

        $student->is_active = ! $student->is_active;
        $student->save();

        $status = $student->is_active ? 'activated' : 'deactivated';

        return redirect()->route('admin.students.index')
            ->with('success', "Student {$student->first_name} {$student->last_name} {$status} successfully.");
    }

    public function filter(Request $request): JsonResponse
    {
        $user = Auth::user();
        $departmentId = $request->department_id;
        $level = $request->level;
        $studySystem = $request->study_system;

        $query = Student::with('user')
            ->whereHas('user', fn ($q) => $q->where('department_id', $departmentId));

        if ($user->role === 'university_admin') {
            $query->whereHas('user', fn ($q) => $q->where('university_id', $user->university_id));
        } elseif (in_array($user->role, ['department_admin', 'staff_admin'], true)) {
            if ((int) $departmentId !== (int) $user->department_id) {
                return response()->json([]);
            }
        }

        if ($level) {
            $query->where('level', $level);
        }

        if ($studySystem) {
            $query->where('study_system', $studySystem);
        }

        $students = $query->get()->map(fn (Student $s) => [
            'id' => $s->id,
            'first_name' => $s->user->first_name,
            'last_name' => $s->user->last_name,
            'level' => $s->level,
            'study_system' => $s->study_system,
        ]);

        return response()->json($students);
    }
}
