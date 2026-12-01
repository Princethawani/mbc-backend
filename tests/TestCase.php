<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** Roles the portal uses (the test database starts with none). */
    protected const ROLES = [
        'Super Admin', 'Newsroom', 'News Editor', 'Production', 'Programmes Approver',
        'Commercial Department', 'Commercial Approver', 'Mobile App User',
    ];

    /**
     * Boot the app and make sure we're NOT pointed at a real database:
     * RefreshDatabase drops every table, so only a local "*_testing" database is allowed.
     */
    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        $config = $app['config'];
        $connection = $config->get('database.connections.' . $config->get('database.default'), []);
        $database = (string) ($connection['database'] ?? '');
        $host = (string) ($connection['host'] ?? '');

        if (!Str::endsWith($database, '_testing') || !in_array($host, ['127.0.0.1', 'localhost', '::1', 'mysql'], true)) {
            throw new RuntimeException(
                "Refusing to run tests against database \"{$database}\" on \"{$host}\". "
                . 'Tests need a local "*_testing" database (see phpunit.xml). '
                . 'If config is cached, run: php artisan config:clear'
            );
        }

        return $app;
    }

    /**
     * Act as $user in a fresh session. Within one test Laravel keeps a single session, and
     * Jetstream's AuthenticateSession signs people out when the session belongs to someone else,
     * so switching users needs a clean session (real users each have their own).
     */
    protected function signInAs(User $user)
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user);
    }

    /** Create the portal roles (idempotent). */
    protected function seedRoles(): void
    {
        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** A user with the given role (null = no role). Password: "password". */
    protected function userWithRole(?string $role, array $attributes = []): User
    {
        $this->seedRoles();
        static $n = 0;
        $n++;

        $user = User::create(array_merge([
            'name'      => ($role ?? 'No Role') . " Tester {$n}",
            'email'     => 'tester' . $n . '.' . Str::random(6) . '@example.test',
            'phone'     => '0999' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'password'  => bcrypt('password'),
            'status'    => 'active',
            'unique_id' => uniqid('T_'),
            'country'   => 'MW',
            'city'      => 'Blantyre',
            'gender'    => 'male',
            'dob'       => '1990-01-01',
        ], $attributes));

        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }
}
