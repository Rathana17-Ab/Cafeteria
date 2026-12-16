<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\Recipe;
use App\Models\User;

class RecipePolicy
{
    public function viewAny(User $user, Counter $counter): bool
    {
        return $user->hasCounterAccess($counter);
    }

    public function view(User $user, Recipe $recipe): bool
    {
        $counter = $recipe->counter;

        return $counter !== null && $user->hasCounterAccess($counter);
    }

    public function manage(User $user, Counter $counter): bool
    {
        if ($user->isCounterAdmin($counter)) {
            return true;
        }

        $vendor = $counter->vendor;

        return $counter->isVendorOperated()
            && $vendor !== null
            && $user->isVendorManager($vendor)
            && $user->hasCounterAccess($counter);
    }

    public function create(User $user, Counter $counter): bool
    {
        return $this->manage($user, $counter);
    }

    public function update(User $user, Recipe $recipe): bool
    {
        $counter = $recipe->counter;

        return $counter !== null && $this->manage($user, $counter);
    }

    public function delete(User $user, Recipe $recipe): bool
    {
        $counter = $recipe->counter;

        return $counter !== null && $this->manage($user, $counter);
    }
}
