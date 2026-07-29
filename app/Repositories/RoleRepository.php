<?php

namespace App\Repositories;

use Spatie\Permission\Models\Role;

class RoleRepository
{
    public function paginate()
    {
        return Role::query()
            ->withCount('users')
            ->paginate();
    }
}
