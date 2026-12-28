<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        if (app()->isLocal()) {
            foreach (['super-admin' => 'superadmin', 'admin' => 'admin', 'member' => 'member'] as $role => $mailbox) {
                $user = User::firstWhere('email', "{$mailbox}@example.com")
                    ?? User::factory()->create(['name' => 'Test '.ucfirst($mailbox), 'email' => "{$mailbox}@example.com"]);

                $user->assignRole($role);

                if ($role === 'member' && $user->profile()->doesntExist()) {
                    Profile::factory()->draft()->for($user)->create();
                }
            }
        }
    }
}
