<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class BulkGenerateInvoicesAction
{
    /**
     * @param  array<int, int|string>  $studentIds
     * @param  array<int, int|string>  $feeIds
     * @return array{created: int, skipped: int, invoices: array<int, Invoice>}
     */
    public function execute(array $studentIds, array $feeIds, string $issuedDate, string $dueDate): array
    {
        return DB::transaction(function () use ($studentIds, $feeIds, $issuedDate, $dueDate): array {
            $created = [];
            $skippedCount = 0;

            foreach ($studentIds as $studentId) {
                foreach ($feeIds as $feeId) {
                    $exists = Invoice::where('student_id', $studentId)
                        ->where('fee_id', $feeId)
                        ->exists();

                    if ($exists) {
                        $skippedCount++;

                        continue;
                    }

                    $created[] = Invoice::create([
                        'student_id' => $studentId,
                        'fee_id' => $feeId,
                        'status' => 'unpaid',
                        'issued_date' => $issuedDate,
                        'due_date' => $dueDate,
                    ]);
                }
            }

            return [
                'created' => count($created),
                'skipped' => $skippedCount,
                'invoices' => $created,
            ];
        });
    }
}
