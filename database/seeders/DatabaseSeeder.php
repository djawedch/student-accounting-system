<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::withoutEvents(function (): void {
            $this->call([
                UniversitySeeder::class,
                DepartmentSeeder::class,
                UserSeeder::class,
                StudentSeeder::class,
                FeeSeeder::class,
                InvoiceSeeder::class,
                PaymentSeeder::class,
                ScholarshipSeeder::class,
                ScholarshipAwardSeeder::class,
                AuditLogSeeder::class,
            ]);
        });
    }
}
