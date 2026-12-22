<?php

namespace App\Actions\Students;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateStudentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'date_of_birth' => $data['date_of_birth'],
                'university_id' => $data['university_id'],
                'department_id' => $data['department_id'],
                'role' => 'student',
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            Student::create([
                'user_id' => $user->id,
                'level' => $data['level'],
                'academic_year' => $data['academic_year'],
                'study_system' => $data['study_system'],
                'baccalaureate_year' => $data['baccalaureate_year'],
            ]);

            return $user->load('student');
        });
    }
}
