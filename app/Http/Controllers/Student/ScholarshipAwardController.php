<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ScholarshipAward;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ScholarshipAwardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('student.scholarshipAwards.scholarship');

        if (! $user->student) {
            abort(404, 'Student profile not found.');
        }

        $awards = $user->student->scholarshipAwards->sortByDesc('created_at');

        return view('student.scholarship-awards.index', compact('awards'));
    }

    public function show(ScholarshipAward $award): View
    {
        $user = Auth::user()->load('student');

        if (! $user->student || $award->student_id !== $user->student->id) {
            abort(403);
        }

        $award->load('scholarship', 'student.user');

        return view('student.scholarship-awards.show', compact('award'));
    }
}
