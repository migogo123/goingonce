<?php

namespace App\Policies;

use App\Models\Administrator;
use App\Models\Category;
use Illuminate\Contracts\Auth\Authenticatable;

// Only administrators manage categories (R1009-R1012)
class CategoryPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $user instanceof Administrator;
    }

    public function create(Authenticatable $user): bool
    {
        return $user instanceof Administrator;
    }

    public function update(Authenticatable $user, Category $category): bool
    {
        return $user instanceof Administrator;
    }

    public function delete(Authenticatable $user, Category $category): bool
    {
        return $user instanceof Administrator;
    }
}