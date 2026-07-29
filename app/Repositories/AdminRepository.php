<?php

namespace App\Repositories;

use App\Models\Admin;

class AdminRepository
{
    public function create(array $adminData): Admin
    {
        return Admin::query()
            ->create($adminData);
    }

    public function findByEmail(string $email): ?Admin
    {
        return Admin::query()->whereEmail($email)->first();
    }

    public function update(Admin $admin, array $adminData): Admin
    {
        $admin->update($adminData);

        return $admin;
    }

    public function delete(Admin $admin): void
    {
        if ($admin->hasMedia()) {
            $admin->clearMediaCollection();
        }

        $admin->delete();
    }
}
