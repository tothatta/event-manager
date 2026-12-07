<?php

namespace Factories;

use App\Models\User;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 *
 */
class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return void
     */
    public function test_default_user_factory_creates_a_customer(): void
    {
        $user = User::factory()->create();
        $this->assertEquals('Customer', $user->role->name);
        $this->assertNull($user->company_id);
    }

    /**
     * @return void
     */
    public function test_super_admin_state_assigns_super_admin_role(): void
    {
        $user = User::factory()->superAdmin()->create();
        $this->assertEquals('SuperAdmin', $user->role->name);
    }

    /**
     * @return void
     */
    public function test_roles_seeder_is_idempotent(): void
    {
        $this->seed(RolesTableSeeder::class);
        $this->seed(RolesTableSeeder::class);
        $this->assertDatabaseCount('roles', 2);
        $this->assertDatabaseHas('roles', ['name' => 'SuperAdmin']);
        $this->assertDatabaseHas('roles', ['name' => 'Customer']);
    }
}
