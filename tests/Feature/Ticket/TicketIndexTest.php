<?php

namespace Tests\Feature\Ticket;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class TicketIndexTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return void
     */
    public function test_tickets_index_requires_authentication(): void
    {
        $this->getJson('/api/tickets')->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_user_can_list_own_tickets(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $first = Ticket::create([
            'user_id' => $user->id,
            'status' => 'bot',
        ]);

        $second = Ticket::create([
            'user_id' => $user->id,
            'status' => 'waiting_for_agent',
        ]);

        $this->getJson(route('tickets.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id);
    }

    /**
     * @return void
     */
    public function test_user_cannot_see_other_users_tickets(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        Ticket::create([
            'user_id' => $anotherUser->id,
            'status' => 'bot',
        ]);

        $this->getJson(route('tickets.index'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /**
     * @return void
     */
    public function test_super_admin_can_see_all_tickets(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Ticket::create([
            'user_id' => $user->id,
            'status' => 'bot',
        ]);

        Ticket::create([
            'user_id' => $anotherUser->id,
            'status' => 'assigned',
        ]);

        $superAdmin = User::factory()->superAdmin()->create();
        Passport::actingAs($superAdmin, [], 'api');

        $this->getJson(route('tickets.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /**
     * @return void
     */
    public function test_tickets_index_validates_filters(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/tickets?status=invalid&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'per_page']);
    }
}
