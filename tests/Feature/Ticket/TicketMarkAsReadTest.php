<?php

namespace Tests\Feature\Ticket;

use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class TicketMarkAsReadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return void
     */
    public function test_mark_as_read_requires_authentication(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $user->id, 'status' => 'bot']);

        $this->patchJson(route('tickets.read', $ticket))
            ->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_ticket_owner_marks_other_and_bot_messages_as_read(): void
    {
        $owner = User::factory()->create();
        $agent = User::factory()->superAdmin()->create();
        $ticket = Ticket::create([
            'user_id' => $owner->id,
            'assigned_id' => $agent->id,
            'status' => 'assigned',
        ]);

        $ownerMessage = Message::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $owner->id,
            'sender_type' => 'user',
            'body' => 'Owner message',
            'read' => false,
        ]);

        $agentMessage = Message::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $agent->id,
            'sender_type' => 'agent',
            'body' => 'Agent reply',
            'read' => false,
        ]);

        $botMessage = Message::create([
            'ticket_id' => $ticket->id,
            'sender_id' => null,
            'sender_type' => 'bot',
            'body' => 'Bot reply',
            'read' => false,
        ]);

        Passport::actingAs($owner, [], 'api');

        $this->patchJson(route('tickets.read', $ticket))
            ->assertNoContent();

        $this->assertFalse((bool) $ownerMessage->fresh()->read);
        $this->assertTrue((bool) $agentMessage->fresh()->read);
        $this->assertTrue((bool) $botMessage->fresh()->read);
    }

    /**
     * @return void
     */
    public function test_assigned_agent_marks_user_messages_as_read(): void
    {
        $owner = User::factory()->create();
        $agent = User::factory()->superAdmin()->create();
        $ticket = Ticket::create([
            'user_id' => $owner->id,
            'assigned_id' => $agent->id,
            'status' => 'assigned',
        ]);

        $ownerMessage = Message::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $owner->id,
            'sender_type' => 'user',
            'body' => 'Need help',
            'read' => false,
        ]);

        Passport::actingAs($agent, [], 'api');

        $this->patchJson(route('tickets.read', $ticket))
            ->assertNoContent();

        $this->assertTrue((bool) $ownerMessage->fresh()->read);
    }

    /**
     * @return void
     */
    public function test_unrelated_user_cannot_mark_ticket_as_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $owner->id, 'status' => 'bot']);

        Passport::actingAs($otherUser, [], 'api');

        $this->patchJson(route('tickets.read', $ticket))
            ->assertForbidden();
    }
}
