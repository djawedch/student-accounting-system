<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\University;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UniversityController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        if (! $user->university_id) {
            abort(404, 'Your university is not assigned.');
        }

        $university = University::with('departments')
            ->findOrFail($user->university_id);

        return view('student.universities.show', compact('university'));
    }
}
