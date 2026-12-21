<?php

namespace App\Actions\Students;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateStudentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $studentUser, array $data): User
    {
        return DB::transaction(function () use ($studentUser, $data): User {
            $userData = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'date_of_birth' => $data['date_of_birth'],
                'university_id' => $data['university_id'],
                'department_id' => $data['department_id'],
                'is_active' => (bool) ($data['is_active'] ?? false),
            ];

            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            $studentUser->update($userData);

            $studentUser->student()->updateOrCreate(
                ['user_id' => $studentUser->id],
                [
                    'level' => $data['level'],
                    'academic_year' => $data['academic_year'],
                    'study_system' => $data['study_system'],
                    'baccalaureate_year' => $data['baccalaureate_year'],
                ]
            );

            return $studentUser->fresh(['student']);
        });
    }
}
