<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Fee;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('student', 'department.fees');

        if (! $user->student) {
            abort(404, 'Student profile not found.');
        }

        if (! $user->department) {
            abort(404, 'Your department is not assigned.');
        }

        $fees = $user->department->fees->sortByDesc('created_at');

        return view('student.fees.index', compact('fees'));
    }

    public function show(Fee $fee): View
    {
        $user = Auth::user();

        if ($fee->department_id !== $user->department_id) {
            abort(403);
        }

        $fee->load('department.university');

        return view('student.fees.show', compact('fee'));
    }
}
