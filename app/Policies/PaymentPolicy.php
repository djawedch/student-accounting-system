<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'university_admin', 'department_admin', 'staff_admin']);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->canAccessPayment($user, $payment);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Payment $payment): bool
    {
        return $this->canAccessPayment($user, $payment);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    protected function canAccessPayment(User $user, Payment $payment): bool
    {
        $studentUser = $payment->invoice?->student?->user;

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
