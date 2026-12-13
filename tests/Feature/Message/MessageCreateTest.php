<?php

namespace Tests\Feature\Message;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class MessageCreateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return void
     */
    public function test_message_create_requires_authentication(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $user->id, 'status' => 'bot']);

        $this->postJson(route('tickets.messages.store', $ticket), [
            'body' => 'Hello',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('messages', 0);
    }

    /**
     * @return void
     */
    public function test_ticket_owner_can_create_message(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $user->id, 'status' => 'bot']);
        Passport::actingAs($user, [], 'api');

        $this->postJson(route('tickets.messages.store', $ticket), [
            'body' => 'Hello support!',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.ticket_id', $ticket->id)
            ->assertJsonPath('data.sender_id', $user->id)
            ->assertJsonPath('data.sender_type', 'user')
            ->assertJsonPath('data.body', 'Hello support!');

        $this->assertDatabaseHas('messages', [
            'ticket_id' => $ticket->id,
            'sender_id' => $user->id,
            'sender_type' => 'user',
            'body' => 'Hello support!',
        ]);
    }

    /**
     * @return void
     */
    public function test_other_user_cannot_create_message_on_ticket(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $owner->id, 'status' => 'bot']);
        Passport::actingAs($otherUser, [], 'api');

        $this->postJson(route('tickets.messages.store', $ticket), [
            'body' => 'Unauthorized message',
        ])->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    /**
     * @return void
     */
    public function test_message_create_validates_body(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $user->id, 'status' => 'bot']);
        Passport::actingAs($user, [], 'api');

        $this->postJson(route('tickets.messages.store', $ticket), [
            'body' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }
}
