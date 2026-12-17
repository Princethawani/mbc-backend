<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Local development only: creates the portal roles and a Super Admin you can sign in with.
 *
 *   php artisan db:seed --class=LocalDevSeeder
 *
 * Sign in at /login with admin@example.test / password.
 */
class LocalDevSeeder extends Seeder
{
    private const ROLES = [
        'Super Admin', 'Newsroom', 'News Editor', 'Production', 'Programmes Approver',
        'Commercial Department', 'Commercial Approver', 'Mobile App User',
    ];

    public function run()
    {
        if (!app()->environment('local')) {
            throw new RuntimeException('LocalDevSeeder only runs with APP_ENV=local.');
        }

        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::where('email', 'admin@example.test')->first() ?? User::create([
            'name'      => 'Local Admin',
            'email'     => 'admin@example.test',
            'phone'     => '0999000000',
            'password'  => bcrypt('password'),
            'status'    => 'active',
            'unique_id' => uniqid('LOCAL_'),
            'country'   => 'MW',
            'city'      => 'Blantyre',
            'gender'    => 'male',
            'dob'       => '1990-01-01',
        ]);

        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole('Super Admin');

        $this->command->info('Super Admin: admin@example.test / password');
    }
}
