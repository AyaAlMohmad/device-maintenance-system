<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Create the demo accounts: an admin, and two management accounts with one lab staff member each.
     */
    public function run(): void
    {
        $this->account('admin@example.com', 'admin', 'مدير النظام', UserRole::Admin, 'الإدارة');

        $first = $this->account('supervisor@example.com', 'supervisor', 'الإدارة', UserRole::Supervisor, 'قسم الشبكات');
        $second = $this->account('management2@example.com', 'management2', 'الإدارة (الصيانة والقياس)', UserRole::Supervisor, 'قسم الصيانة');

        $this->account('technician@example.com', 'technician', 'مخبري', UserRole::Technician, 'قسم الشبكات', $first);
        $this->account('technician2@example.com', 'technician2', 'مخبري 2', UserRole::Technician, 'قسم الصيانة', $second);
    }

    private function account(string $email, string $username, string $name, UserRole $role, string $department, ?User $manager = null): User
    {
        return User::create([
            'email' => $email,
            'username' => $username,
            'name' => $name,
            'role' => $role,
            'department' => $department,
            'manager_id' => $manager?->id,
            'password' => 'password',
        ]);
    }
}
