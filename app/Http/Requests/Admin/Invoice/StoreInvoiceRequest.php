<?php

namespace App\Http\Requests\Admin\Invoice;

use App\Models\Fee;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin'])) {
            return false;
        }

        if (is_array($this->student_ids) && $this->student_ids !== []) {
            $students = Student::with('user')->whereIn('id', $this->student_ids)->get();

            foreach ($students as $student) {
                if ($user->role === 'university_admin' && $student->user?->university_id !== $user->university_id) {
                    return false;
                }

                if ($user->hasRole(['department_admin', 'staff_admin']) && $student->user?->department_id !== $user->department_id) {
                    return false;
                }
            }
        }

        if (is_array($this->fee_ids) && $this->fee_ids !== []) {
            $fees = Fee::with('department')->whereIn('id', $this->fee_ids)->get();

            foreach ($fees as $fee) {
                if ($user->role === 'university_admin' && $fee->department?->university_id !== $user->university_id) {
                    return false;
                }

                if ($user->hasRole(['department_admin', 'staff_admin']) && $fee->department_id !== $user->department_id) {
                    return false;
                }
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'exists:students,id'],
            'fee_ids' => ['required', 'array', 'min:1'],
            'fee_ids.*' => ['required', 'exists:fees,id'],
            'issued_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issued_date'],
        ];
    }
}
