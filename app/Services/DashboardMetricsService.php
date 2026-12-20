<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ScholarshipAward;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function forAdmin(User $user): array
    {
        $studentQuery = Student::query();
        $invoiceQuery = Invoice::query();
        $paymentQuery = Payment::query();
        $awardQuery = ScholarshipAward::query();

        if ($user->role === 'university_admin') {
            $studentQuery->whereHas('user', fn ($q) => $q->where('university_id', $user->university_id));
            $invoiceQuery->whereHas('student.user', fn ($q) => $q->where('university_id', $user->university_id));
            $paymentQuery->whereHas('invoice.student.user', fn ($q) => $q->where('university_id', $user->university_id));
            $awardQuery->whereHas('student.user', fn ($q) => $q->where('university_id', $user->university_id));
        } elseif (in_array($user->role, ['department_admin', 'staff_admin'], true)) {
            $studentQuery->whereHas('user', fn ($q) => $q->where('department_id', $user->department_id));
            $invoiceQuery->whereHas('student.user', fn ($q) => $q->where('department_id', $user->department_id));
            $paymentQuery->whereHas('invoice.student.user', fn ($q) => $q->where('department_id', $user->department_id));
            $awardQuery->whereHas('student.user', fn ($q) => $q->where('department_id', $user->department_id));
        }

        $invoiceStatusCounts = (clone $invoiceQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $paymentsPerMonth = (clone $paymentQuery)
            ->select(['payment_date', 'amount'])
            ->where('payment_date', '>=', now()->subMonths(6)->startOfMonth())
            ->orderBy('payment_date')
            ->get()
            ->groupBy(fn (Payment $payment) => Carbon::parse($payment->payment_date)->format('Y-m'))
            ->map(function ($group, string $yearMonth): array {
                return [
                    'label' => Carbon::createFromFormat('Y-m', $yearMonth)->format('M Y'),
                    'total' => round((float) $group->sum('amount'), 2),
                ];
            })
            ->values();

        return [
            'user' => $user,
            'totalStudents' => (clone $studentQuery)->count(),
            'totalInvoices' => (int) $invoiceStatusCounts->sum(),
            'totalCollected' => round((float) (clone $paymentQuery)->sum('amount'), 2),
            'totalUnpaid' => (int) ($invoiceStatusCounts['unpaid'] ?? 0),
            'totalOverdue' => (int) ($invoiceStatusCounts['overdue'] ?? 0),
            'totalPaid' => (int) ($invoiceStatusCounts['paid'] ?? 0),
            'totalPartiallyPaid' => (int) ($invoiceStatusCounts['partially_paid'] ?? 0),
            'totalScholarshipAwards' => (clone $awardQuery)->count(),
            'totalUniversities' => $user->role === 'super_admin' ? University::count() : null,
            'totalDepartments' => $user->role === 'super_admin' ? Department::count() : null,
            'paymentsPerMonth' => $paymentsPerMonth,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forStudent(User $user): array
    {
        $user->load([
            'university',
            'department',
            'student.invoices.fee',
            'student.invoices.payments',
            'student.scholarshipAwards.scholarship',
        ]);

        $student = $user->student;
        $invoices = $student?->invoices ?? collect();
        $awards = $student?->scholarshipAwards ?? collect();

        $totalInvoiced = round((float) $invoices->sum(fn ($invoice) => (float) ($invoice->fee?->amount ?? 0)), 2);
        $totalPaid = round((float) $invoices->sum(fn ($invoice) => $invoice->totalPaid()), 2);

        return [
            'user' => $user,
            'student' => $student,
            'totalInvoiced' => $totalInvoiced,
            'totalPaid' => $totalPaid,
            'totalRemaining' => max(0.0, round($totalInvoiced - $totalPaid, 2)),
            'activeScholarshipsCount' => $awards->whereIn('status', ['awarded', 'paid'])->count(),
        ];
    }
}