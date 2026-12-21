<?php

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

abstract class BaseUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin'])) {
            return false;
        }

        if ($this->role) {
            $allRoles = [
                'super_admin' => 4,
                'university_admin' => 3,
                'department_admin' => 2,
                'staff_admin' => 1,
                'student' => 0,
            ];

            $requestedRank = $allRoles[$this->role] ?? -1;

            if ($requestedRank >= $user->roleRank()) {
                return false;
            }
        }

        if ($user->role === 'university_admin' && $this->filled('university_id')) {
            if ((int) $this->university_id !== (int) $user->university_id) {
                return false;
            }
        }

        if ($user->role === 'department_admin') {
            if ($this->filled('university_id') && (int) $this->university_id !== (int) $user->university_id) {
                return false;
            }

            if ($this->filled('department_id') && (int) $this->department_id !== (int) $user->department_id) {
                return false;
            }
        }

        return true;
    }

    protected function allowedRoles(): array
    {
        $authUser = Auth::user();

        $allRoles = [
            'super_admin' => 4,
            'university_admin' => 3,
            'department_admin' => 2,
            'staff_admin' => 1,
            'student' => 0,
        ];

        return array_keys(array_filter(
            $allRoles,
            fn (int $rank) => $rank < $authUser->roleRank()
        ));
    }

    protected function commonRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'university_id' => [
                'nullable',
                Rule::requiredIf(in_array($this->role, ['university_admin', 'department_admin', 'staff_admin'], true)),
                'exists:universities,id',
            ],
            'department_id' => [
                'nullable',
                Rule::requiredIf(in_array($this->role, ['department_admin', 'staff_admin'], true)),
                'exists:departments,id',
            ],
            'role' => ['required', 'string', Rule::in([
                'super_admin',
                'university_admin',
                'department_admin',
                'staff_admin',
                'student',
            ])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
