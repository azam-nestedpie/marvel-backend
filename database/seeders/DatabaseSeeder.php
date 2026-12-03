<?php

namespace Database\Seeders;

use App\Actions\Auth\SyncPermissions;
use App\Support\ContentCache;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Production-safe seed: roles/permissions and the company's real content.
 * It creates no user accounts. The first Super Admin is set up with
 * `php artisan marvel:install`; sample users come from DemoSeeder (local only).
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app(SyncPermissions::class)->handle();

        $this->call([
            DepartmentSeeder::class,
            ProductSeeder::class,
        ]);

        // Model events are muted while seeding, so invalidate cached content explicitly.
        ContentCache::flush();
    }
}
