<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call([
            PermissionSeeder::class,
            PanelSeeder::class,
            AssignPermissionSeeder::class,
            SettingsSeeder::class,
            LanguageSeeder::class,
            CountrySeeder::class,
            CurrencySeeder::class,
            GenderSeeder::class,
            SmsTemplateSeeder::class,
            EmailTemplateSeeder::class,
            NotificationEventSeeder::class,
            ProfileTypeSeeder::class,
        ]);
        // Safe to re-run: reuse the superadmin if it already exists.
        $user = User::where('email', 'superadmin@gmail.com')->first()
            ?? User::factory()->create([
                'name' => 'superadmin',
                'email' => 'superadmin@gmail.com',
                'password' => bcrypt('password'),
            ]);
        $user->assignRole('superadmin');
        $user->panels()->syncWithoutDetaching([1]);

    }
}
