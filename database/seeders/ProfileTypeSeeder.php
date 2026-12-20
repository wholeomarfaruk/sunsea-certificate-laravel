<?php

namespace Database\Seeders;

use App\Models\Panel;
use App\Models\ProfileType;
use Illuminate\Database\Seeder;

/**
 * Default profile types: Employee, Owner and Student. Edit, deactivate or
 * delete them from Admin → Profiles → Profile Types; add others the same way.
 *
 * Only creates missing types — re-seeding never overwrites admin changes.
 */
class ProfileTypeSeeder extends Seeder
{
    public function run(): void
    {
        $adminPanel = Panel::where('slug', 'admin')->value('id');

        $types = [
            [
                'name' => 'Employee',
                'plural_name' => 'Employees',
                'slug' => 'employee',
                'description' => 'Staff members working for the business.',
                'icon' => 'briefcase',
                'color' => 'emerald',
                'code_prefix' => 'EMP',
                'allow_login' => true,
                'default_role' => 'admin',
                'default_panel_id' => $adminPanel,
                'assign_on_registration' => false,
                'sort_order' => 1,
                'fields' => [
                    ['key' => 'department', 'label' => 'Department', 'type' => 'text', 'required' => false],
                    ['key' => 'joining_date', 'label' => 'Joining Date', 'type' => 'date', 'required' => false],
                    ['key' => 'employment_type', 'label' => 'Employment Type', 'type' => 'select', 'options' => ['Full-time', 'Part-time', 'Contract', 'Intern'], 'required' => false],
                    ['key' => 'salary', 'label' => 'Salary', 'type' => 'number', 'required' => false],
                ],
            ],
            [
                'name' => 'Owner',
                'plural_name' => 'Owners',
                'slug' => 'owner',
                'description' => 'Business owners, partners and shareholders.',
                'icon' => 'crown',
                'color' => 'violet',
                'code_prefix' => 'OWN',
                'allow_login' => true,
                'default_role' => 'admin',
                'default_panel_id' => $adminPanel,
                'assign_on_registration' => false,
                'sort_order' => 2,
                'fields' => [
                    ['key' => 'ownership_percentage', 'label' => 'Ownership %', 'type' => 'number', 'required' => false],
                ],
            ],
            [
                // Code = the 8-digit student number, no prefix: 10100001, 10100002…
                'name' => 'Student',
                'plural_name' => 'Students',
                'slug' => 'student',
                'description' => 'Trainees enrolled in courses who receive certificates.',
                'icon' => 'book-open',
                'color' => 'sky',
                'code_prefix' => '',
                'code_padding' => 8,
                'next_number' => 10100001,
                'allow_login' => false,
                'default_role' => null,
                'default_panel_id' => null,
                'assign_on_registration' => false,
                'sort_order' => 3,
                'fields' => [],
            ],
        ];

        foreach ($types as $type) {
            ProfileType::firstOrCreate(['slug' => $type['slug']], $type);
        }
    }
}
