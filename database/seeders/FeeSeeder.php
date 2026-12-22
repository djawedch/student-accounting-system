<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Fee;
use Illuminate\Database\Seeder;

class FeeSeeder extends Seeder
{
    public function run()
    {
        Department::all()->each(function ($department) {
            Fee::factory(3)->create([
                'department_id' => $department->id,
            ]);
        });
    }
}
