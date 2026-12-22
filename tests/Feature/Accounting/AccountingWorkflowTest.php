<?php

use App\Actions\Students\CreateStudentAction;
use App\Models\AuditLog;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Scholarship;
use App\Models\ScholarshipAward;
use App\Models\Student;
use App\Models\User;

// ─── Payment Overpayment & Invoice Status Transitions ───────────────────────

test('recording partial and full payments updates invoice status accurately', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();
    $studentUser = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 10000.00]);
    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'unpaid',
    ]);

    // First partial payment -> partially_paid
    $this->actingAs($admin)->post(route('admin.payments.store'), [
        'invoice_id' => $invoice->id,
        'amount' => 4000.00,
        'payment_method' => 'cash',
        'payment_date' => now()->toDateString(),
    ])->assertRedirect();

    expect($invoice->fresh()->status)->toBe('partially_paid');

    // Second payment covering remaining balance -> paid
    $this->actingAs($admin)->post(route('admin.payments.store'), [
        'invoice_id' => $invoice->id,
        'amount' => 6000.00,
        'payment_method' => 'ccp',
        'payment_date' => now()->toDateString(),
    ])->assertRedirect();

    expect($invoice->fresh()->status)->toBe('paid');
});

test('payment exceeding remaining invoice balance is rejected', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();
    $studentUser = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 5000.00]);
    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'unpaid',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
        'invoice_id' => $invoice->id,
        'amount' => 5500.00,
        'payment_method' => 'bank_transfer',
        'payment_date' => now()->toDateString(),
    ]);

    $response->assertSessionHasErrors('amount');
    expect(Payment::where('invoice_id', $invoice->id)->count())->toBe(0);
});

test('updating a payment recalculates invoice status and blocks overpayment', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();
    $studentUser = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 8000.00]);
    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'paid',
    ]);
    $payment = Payment::factory()->create([
        'invoice_id' => $invoice->id,
        'amount' => 8000.00,
    ]);

    // Reducing payment downgrades invoice to partially_paid
    $this->actingAs($admin)->put(route('admin.payments.update', $payment), [
        'amount' => 3000.00,
        'payment_method' => 'cash',
        'payment_date' => now()->toDateString(),
    ])->assertRedirect(route('admin.payments.show', $payment));

    expect($invoice->fresh()->status)->toBe('partially_paid');

    // Exceeding fee amount is blocked
    $this->actingAs($admin)->put(route('admin.payments.update', $payment), [
        'amount' => 9000.00,
        'payment_method' => 'cash',
        'payment_date' => now()->toDateString(),
    ])->assertSessionHasErrors('amount');
});

// ─── Bulk Invoice Generation & AuditObserver ────────────────────────────────

test('bulk invoice generation skips duplicates and logs once via AuditObserver', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();
    $studentUser = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $fee1 = Fee::factory()->create(['department_id' => $department->id]);
    $fee2 = Fee::factory()->create(['department_id' => $department->id]);

    // Pre-existing invoice for fee1
    Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee1->id,
    ]);

    $auditCountBefore = AuditLog::where('model_type', 'Invoice')->count();

    $response = $this->actingAs($admin)->post(route('admin.invoices.store'), [
        'student_ids' => [$student->id],
        'fee_ids' => [$fee1->id, $fee2->id],
        'issued_date' => now()->toDateString(),
        'due_date' => now()->addDays(30)->toDateString(),
    ]);

    $response->assertRedirect(route('admin.invoices.index'));
    expect(Invoice::where('student_id', $student->id)->count())->toBe(2);
    expect(AuditLog::where('model_type', 'Invoice')->count())->toBe($auditCountBefore + 1);
});

// ─── Cross-Tenant IDOR Prevention ───────────────────────────────────────────

test('university_admin cannot create a student in another university', function () {
    [$university1, $department1] = createUniWithDept();
    [$university2, $department2] = createUniWithDept();
    $admin = uniAdmin($university1);

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Cross',
        'last_name' => 'Tenant',
        'email' => 'cross.tenant@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'date_of_birth' => '2002-05-10',
        'university_id' => $university2->id,
        'department_id' => $department2->id,
        'level' => 'L1',
        'academic_year' => '2025-2026',
        'study_system' => 'LMD',
        'baccalaureate_year' => 2023,
    ]);

    $response->assertStatus(403);
});

// ─── Student Dashboard Metrics ──────────────────────────────────────────────

test('student dashboard renders financial summary metrics without lazy loading', function () {
    [$university, $department] = createUniWithDept();
    $user = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $user->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 12000.00]);
    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'partially_paid',
    ]);
    Payment::factory()->create([
        'invoice_id' => $invoice->id,
        'amount' => 5000.00,
    ]);

    $response = $this->actingAs($user)->get(route('student.dashboard'));

    $response->assertStatus(200)
        ->assertSee('12,000.00 DZD')
        ->assertSee('5,000.00 DZD')
        ->assertSee('7,000.00 DZD');
});

// ─── Cancelled Invoice Guard ────────────────────────────────────────────────

test('recording a payment on a cancelled invoice is rejected', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();
    $studentUser = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $fee = Fee::factory()->create(['department_id' => $department->id, 'amount' => 5000.00]);
    $invoice = Invoice::factory()->create([
        'student_id' => $student->id,
        'fee_id' => $fee->id,
        'status' => 'cancelled',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
        'invoice_id' => $invoice->id,
        'amount' => 1000.00,
        'payment_method' => 'cash',
        'payment_date' => now()->toDateString(),
    ]);

    $response->assertSessionHasErrors('invoice_id');
    expect(Payment::where('invoice_id', $invoice->id)->count())->toBe(0);
});

// ─── Scholarship Award Actions ──────────────────────────────────────────────

test('granting and updating a scholarship award sets initial status and auto-fills paid_at', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();
    $studentUser = studentUser($department, $university);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $scholarship = Scholarship::factory()->create(['amount' => 25000.00]);

    // Grant award via GrantScholarshipAwardAction
    $this->actingAs($admin)->post(route('admin.scholarship-awards.store'), [
        'student_ids' => [$student->id],
        'scholarship_ids' => [$scholarship->id],
        'grant_date' => now()->toDateString(),
        'reference' => 'SCH-2026-001',
    ])->assertRedirect(route('admin.scholarship-awards.index'));

    $award = ScholarshipAward::where('student_id', $student->id)->firstOrFail();
    expect($award->status)->toBe('awarded')
        ->and($award->paid_at)->toBeNull();

    // Update status to paid via UpdateScholarshipAwardAction -> auto-populates paid_at
    $this->actingAs($admin)->put(route('admin.scholarship-awards.update', $award), [
        'student_id' => $student->id,
        'scholarship_id' => $scholarship->id,
        'grant_date' => $award->grant_date->toDateString(),
        'status' => 'paid',
        'reference' => 'SCH-2026-001',
    ])->assertRedirect(route('admin.scholarship-awards.index'));

    expect($award->fresh()->status)->toBe('paid')
        ->and($award->fresh()->paid_at)->not->toBeNull();
});

// ─── Student Actions & Atomic Rollbacks ─────────────────────────────────────

test('creating and updating a student atomically manages both user and student records', function () {
    $admin = superAdmin();
    [$university, $department] = createUniWithDept();

    // Create via CreateStudentAction
    $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Amine',
        'last_name' => 'Khelifi',
        'email' => 'amine.khelifi@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'date_of_birth' => '2003-04-12',
        'university_id' => $university->id,
        'department_id' => $department->id,
        'level' => 'L2',
        'academic_year' => '2025-2026',
        'study_system' => 'LMD',
        'baccalaureate_year' => 2022,
        'is_active' => 1,
    ])->assertRedirect(route('admin.students.index'));

    $createdUser = User::where('email', 'amine.khelifi@example.com')->firstOrFail();
    expect($createdUser->role)->toBe('student')
        ->and($createdUser->student)->not->toBeNull()
        ->and($createdUser->student->level)->toBe('L2');

    // Update via UpdateStudentAction
    $this->actingAs($admin)->put(route('admin.students.update', $createdUser), [
        'first_name' => 'Amine',
        'last_name' => 'Khelifi',
        'email' => 'amine.khelifi@example.com',
        'date_of_birth' => '2003-04-12',
        'university_id' => $university->id,
        'department_id' => $department->id,
        'level' => 'L3',
        'academic_year' => '2026-2027',
        'study_system' => 'LMD',
        'baccalaureate_year' => 2022,
        'is_active' => 1,
    ])->assertRedirect(route('admin.students.index'));

    expect($createdUser->fresh()->student->level)->toBe('L3');
});

test('CreateStudentAction rolls back user creation if student profile creation fails', function () {
    [$university, $department] = createUniWithDept();
    $action = app(CreateStudentAction::class);

    Student::creating(function (): void {
        throw new \RuntimeException('Simulated student profile failure');
    });

    try {
        expect(fn () => $action->execute([
            'first_name' => 'Rollback',
            'last_name' => 'Test',
            'email' => 'rollback.test@example.com',
            'password' => 'password123',
            'date_of_birth' => '2003-01-01',
            'university_id' => $university->id,
            'department_id' => $department->id,
            'level' => 'L1',
            'academic_year' => '2025-2026',
            'study_system' => 'LMD',
            'baccalaureate_year' => 2022,
            'is_active' => true,
        ]))->toThrow(\RuntimeException::class, 'Simulated student profile failure');

        expect(User::where('email', 'rollback.test@example.com')->exists())->toBeFalse();
    } finally {
        Student::flushEventListeners();
    }
});

// ─── Additional Cross-Tenant IDOR Edge Cases ────────────────────────────────

test('department_admin cannot create a student in another department of the same university', function () {
    [$university, $department1] = createUniWithDept();
    $department2 = createDepartment($university);
    $admin = deptAdmin($department1, $university);

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Other',
        'last_name' => 'Dept',
        'email' => 'other.dept@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'date_of_birth' => '2003-02-15',
        'university_id' => $university->id,
        'department_id' => $department2->id,
        'level' => 'L1',
        'academic_year' => '2025-2026',
        'study_system' => 'LMD',
        'baccalaureate_year' => 2023,
    ]);

    $response->assertStatus(403);
});

test('university_admin cannot create a fee for a department in another university', function () {
    [$university1, $department1] = createUniWithDept();
    [$university2, $department2] = createUniWithDept();
    $admin = uniAdmin($university1);

    $response = $this->actingAs($admin)->post(route('admin.fees.store'), [
        'name' => 'Unauthorized Cross-Uni Fee',
        'department_id' => $department2->id,
        'amount' => 3000.00,
        'academic_year' => '2025-2026',
    ]);

    $response->assertStatus(403);
});
