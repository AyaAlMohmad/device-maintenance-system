<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Add the institute's departments, leaving existing records untouched.
     */
    public function run(): void
    {
        foreach (['قسم الشبكات', 'قسم البرمجيات', 'قسم الصيانة'] as $name) {
            Department::firstOrCreate(['name' => $name]);
        }
    }
}
