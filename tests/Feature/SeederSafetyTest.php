<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoNurserySeeder;
use Database\Seeders\NurserySeeder;
use Database\Seeders\SuperAdminSeeder;
use Database\Seeders\UsersSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RuntimeException;
use Tests\TestCase;

/** S4: no default admin accounts, and no demo data on the live site. */
class SeederSafetyTest extends TestCase
{
    use DatabaseTransactions;

    private const KEYS = ['SUPER_ADMIN_EMAIL', 'SUPER_ADMIN_PASSWORD', 'DEMO_USER_PASSWORD'];

    protected function tearDown(): void
    {
        foreach (self::KEYS as $key) {
            $this->setEnv($key, null);
        }
        parent::tearDown();
    }

    private function setEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);

            return;
        }
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }

    private function assertSeederFails(string $seeder, string $message): void
    {
        try {
            $this->app->make($seeder)->setContainer($this->app)->__invoke();
            $this->fail("{$seeder} should have stopped.");
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }
    }

    public function test_super_admin_needs_an_email_and_a_strong_password_from_env(): void
    {
        $this->setEnv('SUPER_ADMIN_EMAIL', null);
        $this->setEnv('SUPER_ADMIN_PASSWORD', null);
        $admins = User::where('role', 'super_admin')->count();
        $this->assertSeederFails(SuperAdminSeeder::class, 'SUPER_ADMIN_EMAIL is not set');
        $this->assertSame($admins, User::where('role', 'super_admin')->count());

        $this->setEnv('SUPER_ADMIN_EMAIL', 'owner-admin@example.test');
        $this->assertSeederFails(SuperAdminSeeder::class, 'SUPER_ADMIN_PASSWORD is not set');
        $this->setEnv('SUPER_ADMIN_PASSWORD', 'admin123');
        $this->assertSeederFails(SuperAdminSeeder::class, 'at least 12 characters');

        $this->setEnv('SUPER_ADMIN_PASSWORD', 'a-long-unique-passphrase');
        $this->seed(SuperAdminSeeder::class);
        $this->assertSame('super_admin', User::where('email', 'owner-admin@example.test')->value('role'));
    }

    public function test_demo_seeders_never_run_on_the_live_site(): void
    {
        $this->app['env'] = 'production';

        foreach ([UsersSeeder::class, NurserySeeder::class, DemoNurserySeeder::class] as $seeder) {
            $this->assertSeederFails($seeder, 'must never run on the live site');
        }
    }
}
