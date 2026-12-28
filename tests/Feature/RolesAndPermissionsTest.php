<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_gives_the_member_role_without_admin_permissions(): void
    {
        $this->post('/register', [
            'gender' => 'male',
            'date_of_birth' => now()->subYears(30)->toDateString(),
            'city' => 'London',
            'name' => 'New Member',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'consent' => true,
        ]);

        $user = User::where('email', 'new@example.com')->firstOrFail();

        $this->assertSame(['member'], $user->getRoleNames()->all());
        $this->assertFalse($user->can('review profiles'));
    }

    public function test_permission_middleware_allows_admins_and_blocks_members(): void
    {
        Route::middleware(['web', 'auth', 'permission:review profiles'])->get('/_permission-check', fn (): string => 'ok');

        $this->actingAs(User::factory()->create()->assignRole('member'))->get('/_permission-check')->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole('admin'))->get('/_permission-check')->assertOk();
    }
}
