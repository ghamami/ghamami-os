<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/** کارشناس فقط به مشتری‌های خودش دسترسی دارد؛ مدیر به همه. */
class CustomerPolicy
{
    public function view(User $user, Customer $customer): bool
    {
        return $user->isAdmin() || $customer->assigned_to === $user->id;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer);
    }
}
