<?php

namespace Tests\Fixtures;

use App\Models\Panel;
use App\Models\ProfileType;
use Illuminate\Database\Seeder;

/**
 * Customer and Vendor profile types for the profile-system tests.
 * They were removed from the app's ProfileTypeSeeder (this project only
 * uses Employee, Owner and Student), but the tests still exercise the
 * generic profile system with them: custom fields, codes, login on registration.
 */
class CustomerVendorProfileTypesSeeder extends Seeder
{
    public function run(): void
    {
        $userPanel = Panel::where('slug', 'user')->value('id');

        $types = [
            [
                'name' => 'Customer',
                'plural_name' => 'Customers',
                'slug' => 'customer',
                'description' => 'People or businesses that buy from you.',
                'icon' => 'shopping-bag',
                'color' => 'indigo',
                'code_prefix' => 'CUS',
                'allow_login' => true,
                'default_role' => 'user',
                'default_panel_id' => $userPanel,
                'assign_on_registration' => true,
                'sort_order' => 1,
                'fields' => [
                    ['key' => 'customer_group', 'label' => 'Customer Group', 'type' => 'select', 'options' => ['Retail', 'Wholesale', 'VIP'], 'required' => false],
                    ['key' => 'credit_limit', 'label' => 'Credit Limit', 'type' => 'number', 'required' => false],
                ],
            ],
            [
                'name' => 'Vendor',
                'plural_name' => 'Vendors',
                'slug' => 'vendor',
                'description' => 'Suppliers and service providers you buy from.',
                'icon' => 'package',
                'color' => 'amber',
                'code_prefix' => 'VEN',
                'allow_login' => false,
                'default_role' => null,
                'default_panel_id' => null,
                'assign_on_registration' => false,
                'sort_order' => 3,
                'fields' => [
                    ['key' => 'payment_terms', 'label' => 'Payment Terms', 'type' => 'select', 'options' => ['Advance', 'On delivery', 'Net 15', 'Net 30', 'Net 60'], 'required' => false],
                    ['key' => 'bank_account', 'label' => 'Bank Account', 'type' => 'text', 'required' => false],
                ],
            ],
        ];

        foreach ($types as $type) {
            ProfileType::firstOrCreate(['slug' => $type['slug']], $type);
        }
    }
}
