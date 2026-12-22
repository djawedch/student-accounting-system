<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        if (! $user->department_id) {
            abort(404, 'Your department is not assigned.');
        }

        $department = Department::with('university', 'fees')
            ->findOrFail($user->department_id);

        return view('student.departments.show', compact('department'));
    }
}
