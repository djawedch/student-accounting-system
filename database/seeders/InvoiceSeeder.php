<?php

namespace Database\Seeders;

use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run()
    {
        Student::with('user')->each(function ($student) {
            $fees = Fee::where('department_id', $student->user->department_id)->get();

            if ($fees->count()) {
                foreach ($fees->random(min(3, $fees->count())) as $fee) {
                    Invoice::factory()->create([
                        'student_id' => $student->id,
                        'fee_id' => $fee->id,
                    ]);
                }
            }
        });
    }
}
