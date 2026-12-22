<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin']);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->canAccessInvoice($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->canAccessInvoice($user, $invoice);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    protected function canAccessInvoice(User $user, Invoice $invoice): bool
    {
        $studentUser = $invoice->student?->user;

        if (! $studentUser) {
            return false;
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'university_admin') {
            return $studentUser->university_id === $user->university_id;
        }

        if ($user->hasRole(['department_admin', 'staff_admin'])) {
            return $studentUser->department_id === $user->department_id;
        }

        return false;
    }
}
