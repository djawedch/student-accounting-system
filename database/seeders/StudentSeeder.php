<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run()
    {
        User::where('role', 'student')->each(function ($user) {
            Student::factory()->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
