<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    private const GUARD = 'admin';

    private const PERMISSIONS = [
        'admins' => [
            'show admins',
            'create admin',
            'update admin',
            'delete admin',
        ],
        'users' => [
            'show users',
            'view user',
            'create user',
            'update user',
            'delete user',
        ],
        'clinics' => [
            'show clinics',
            'create clinic',
            'update clinic',
            'delete clinic',
        ],
        'bookings' => [
            'show bookings',
            'view booking',
        ],
        'booking_calender' => [
            'update booking calender',
        ],
        'doctor_page' => [
            'update doctor page',
        ],
        'settings' => [
            'update settings',
        ],
        'roles' => [
            'show roles',
            'create role',
            'update role',
            'delete role',
        ],
        'notifications' => [
            'show notification',
        ],
        'grouped_notifications' => [
            'show grouped notification',
            'create grouped notification',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::PERMISSIONS as $group => $permissions) {
            foreach ($permissions as $permission) {
                Permission::updateOrCreate(
                    ['name' => $permission, 'guard_name' => self::GUARD],
                    ['group_name' => $group],
                );
            }
        }
    }
}
