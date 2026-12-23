<?php

namespace App\Policies;

use App\Models\{TaxCase, User};

class TaxCasePolicy
{
    public function view(User $user, TaxCase $case): bool
    {
        return $case->user_id === $user->id;
    }
    public function update(User $user, TaxCase $case): bool
    {
        return $this->view($user, $case);
    }
    public function delete(User $user, TaxCase $case): bool
    {
        return $this->view($user, $case);
    }
}
