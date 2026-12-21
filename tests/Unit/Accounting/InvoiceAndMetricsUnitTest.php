<?php

use App\Models\Department;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Scholarship;
use App\Models\ScholarshipAward;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('Invoice remainingAmount and recalculateStatus handle unpaid, overdue, partial, paid, and cancelled states', function () {
    $university = University::factory()->create();
    $department = Department::factory()->create(['university_id' => $university->id]);
    $user = User::factory()->create([
        'university_id' => $university->id,
        'department_id' => $department->id,
        'role' => 'student',
    ]);
    $student = Student::factory()->create(['user_id' => $user->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 10000.00]);

    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'unpaid',
        'due_date' => now()->addDays(10),
    ]);

    expect($invoice->remainingAmount())->toBe(10000.00)
        ->and($invoice->recalculateStatus())->toBe('unpaid');

    // Overdue when past due_date with zero payments
    $invoice->update(['due_date' => now()->subDay()]);
    expect($invoice->recalculateStatus())->toBe('overdue');

    // Partially paid
    Payment::factory()->create(['invoice_id' => $invoice->id, 'amount' => 3500.00]);
    expect($invoice->fresh()->remainingAmount())->toBe(6500.00)
        ->and($invoice->fresh()->recalculateStatus())->toBe('partially_paid');

    // Fully paid
    Payment::factory()->create(['invoice_id' => $invoice->id, 'amount' => 6500.00]);
    expect($invoice->fresh()->remainingAmount())->toBe(0.00)
        ->and($invoice->fresh()->recalculateStatus())->toBe('paid');

    // Cancelled status is preserved regardless of payments
    $invoice->update(['status' => 'cancelled']);
    expect($invoice->fresh()->recalculateStatus())->toBe('cancelled');
});

test('DashboardMetricsService computes scoped KPIs for admins and financial totals for students', function () {
    $university = University::factory()->create();
    $department = Department::factory()->create(['university_id' => $university->id]);

    $admin = User::factory()->create([
        'university_id' => $university->id,
        'department_id' => null,
        'role' => 'university_admin',
    ]);

    $user = User::factory()->create([
        'university_id' => $university->id,
        'department_id' => $department->id,
        'role' => 'student',
    ]);
    $student = Student::factory()->create(['user_id' => $user->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 15000.00]);
    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'partially_paid',
    ]);
    Payment::factory()->create(['invoice_id' => $invoice->id, 'amount' => 5000.00]);

    $scholarship = Scholarship::factory()->create(['amount' => 20000.00]);
    ScholarshipAward::factory()->create([
        'student_id' => $student->id,
        'scholarship_id' => $scholarship->id,
        'status' => 'awarded',
    ]);

    $service = app(DashboardMetricsService::class);

    $adminMetrics = $service->forAdmin($admin);
    expect($adminMetrics['totalStudents'])->toBe(1)
        ->and($adminMetrics['totalInvoices'])->toBe(1)
        ->and($adminMetrics['totalCollected'])->toBe(5000.00)
        ->and($adminMetrics['totalUniversities'])->toBeNull();

    $studentMetrics = $service->forStudent($user);
    expect($studentMetrics['totalInvoiced'])->toBe(15000.00)
        ->and($studentMetrics['totalPaid'])->toBe(5000.00)
        ->and($studentMetrics['totalRemaining'])->toBe(10000.00)
        ->and($studentMetrics['activeScholarshipsCount'])->toBe(1);
});
