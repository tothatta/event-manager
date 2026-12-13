<?php

namespace Tests\Feature\Ticket;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class TicketCreateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return void
     */
    public function test_ticket_create_requires_authentication(): void
    {
        $this->postJson('/api/tickets')
            ->assertUnauthorized();

        $this->assertDatabaseCount('tickets', 0);
    }

    /**
     * @return void
     */
    public function test_user_can_create_ticket(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson(route('tickets.store'))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'bot')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.assigned', null);

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'assigned_id' => null,
            'status' => 'bot',
        ]);
    }

    /**
     * @return void
     */
    public function test_user_cannot_create_ticket_for_another_user_or_override_status(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson(route('tickets.store'), [
            'user_id' => $anotherUser->id,
            'assigned_id' => $anotherUser->id,
            'status' => 'assigned',
        ])->assertStatus(201);

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'assigned_id' => null,
            'status' => 'bot',
        ]);

        $this->assertDatabaseMissing('tickets', [
            'user_id' => $anotherUser->id,
        ]);
    }
}
