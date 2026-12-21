<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Scholarship;
use App\Models\ScholarshipAward;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\FeePolicy;
use App\Policies\InvoicePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ScholarshipAwardPolicy;
use App\Policies\ScholarshipPolicy;
use App\Policies\StudentPolicy;
use App\Policies\UniversityPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        University::class => UniversityPolicy::class,
        Department::class => DepartmentPolicy::class,
        Fee::class => FeePolicy::class,
        Invoice::class => InvoicePolicy::class,
        Payment::class => PaymentPolicy::class,
        Student::class => StudentPolicy::class,
        Scholarship::class => ScholarshipPolicy::class,
        ScholarshipAward::class => ScholarshipAwardPolicy::class,
        User::class => UserPolicy::class,
        AuditLog::class => AuditLogPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
