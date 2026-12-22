<?php

namespace App\Http\Requests\Admin\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin'])) {
            return false;
        }

        if ($user->role === 'university_admin' && $this->filled('university_id')) {
            return (int) $this->university_id === (int) $user->university_id;
        }

        if ($user->hasRole(['department_admin', 'staff_admin'])) {
            if ($this->filled('university_id') && (int) $this->university_id !== (int) $user->university_id) {
                return false;
            }

            if ($this->filled('department_id') && (int) $this->department_id !== (int) $user->department_id) {
                return false;
            }
        }

        return true;
    }

    public function rules(): array
    {
        $studentId = $this->route('student')->id;

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($studentId),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'university_id' => ['required', 'exists:universities,id'],
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(
                    fn ($query) => $query->where('university_id', $this->university_id)
                ),
            ],
            'level' => ['required', 'in:L1,L2,L3,M1,M2'],
            'academic_year' => ['required', 'string', 'max:9'],
            'study_system' => ['required', 'in:LMD,Classic'],
            'baccalaureate_year' => ['required', 'integer', 'min:1900', 'max:'.date('Y')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
