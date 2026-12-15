<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, ReferenceDataSeeder::class]);

        // First administrator. The password comes from the environment; it is never hard-coded (NFFRQ014).
        if (! User::query()->exists()) {
            $password = env('HGRM_ADMIN_PASSWORD') ?: Str::password(16);
            User::query()->create([
                'name' => 'System Administrator',
                'email' => env('HGRM_ADMIN_EMAIL', 'admin@hgrm.local'),
                'password' => $password,
                'role_id' => Role::query()->where('slug', 'admin')->value('id'),
            ])->forceFill(['password_changed_at' => env('HGRM_ADMIN_PASSWORD') ? now() : null])->save();
            if (! env('HGRM_ADMIN_PASSWORD')) {
                $this->command?->warn('Admin created: '.env('HGRM_ADMIN_EMAIL', 'admin@hgrm.local')." / {$password} (must be changed at first sign-in)");
            }
        }

        if (app()->environment('local', 'testing', 'training', 'staging') && env('HGRM_SEED_DEMO', false)) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
