<?php

namespace App\Http\Requests\Admin\ScholarshipAward;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateScholarshipAwardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();
        $award = $this->route('award');

        if (! $user || ! $award || ! $award->student) {
            return false;
        }

        $studentUser = $award->student->user;

        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'university_admin') {
            return $studentUser?->university_id === $user->university_id;
        }

        if ($user->role === 'department_admin') {
            return $studentUser?->department_id === $user->department_id;
        }

        return false;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'scholarship_id' => ['required', 'exists:scholarships,id'],
            'grant_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:grant_date'],
            'status' => ['required', 'in:awarded,paid,cancelled'],
            'paid_at' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'The student field is required.',
            'student_id.exists' => 'The selected student does not exist.',
            'scholarship_id.required' => 'The scholarship field is required.',
            'scholarship_id.exists' => 'The selected scholarship does not exist.',
        ];
    }
}
