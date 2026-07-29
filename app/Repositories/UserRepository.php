<?php

namespace App\Repositories;

use App\Models\User;

class UserRepository
{
    public function create(array $userData): User
    {
        return User::query()
            ->create($userData);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->whereEmail($email)->first();
    }

    public function update(User $user, array $userData): User
    {
        $user->update($userData);

        return $user;
    }

    public function delete(User $user): void
    {
        if ($user->hasMedia()) {
            $user->clearMediaCollection();
        }

        $user->delete();
    }
}
