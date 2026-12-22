<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $student = Student::with('user')->inRandomOrder()->first();

        if (! $student) {
            $university = University::factory()->create();
            $department = Department::factory()->create(['university_id' => $university->id]);
            $user = User::factory()->student($department->id, $university->id)->create();
            $student = Student::factory()->create(['user_id' => $user->id]);
        }

        $fee = Fee::where('department_id', $student->user->department_id)->inRandomOrder()->first();

        $issued = fake()->dateTimeBetween('-1 year', 'now');
        $due = (clone $issued)->modify('+30 days');

        return [
            'student_id' => $student->id,
            'fee_id' => $fee?->id ?? Fee::factory()->create(['department_id' => $student->user->department_id])->id,
            'status' => fake()->randomElement(['unpaid', 'partially_paid', 'paid', 'overdue']),
            'issued_date' => $issued,
            'due_date' => $due,
            'created_at' => $issued,
            'updated_at' => $issued,
        ];
    }
}
