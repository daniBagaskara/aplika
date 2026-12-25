<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('aplika.super_admin.email', 'superadmin@aplika.id');
        $name = (string) config('aplika.super_admin.name', 'Super Admin Aplika');
        $password = (string) config('aplika.super_admin.password', 'password123');

        User::withoutSchoolScope()->updateOrCreate(
            ['email' => $email],
            [
                'school_id' => null,
                'name' => $name,
                'password' => $password,
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ]
        );
    }
}
