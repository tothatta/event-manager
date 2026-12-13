<?php

namespace App\Events;

use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 *
 */
class TicketAssignedEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param Ticket $ticket
     */
    public function __construct(public readonly Ticket $ticket) {}

    /**
     * @return PrivateChannel[]
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.'.$this->ticket->assigned_id),
        ];
    }

    /**
     * @return string
     */
    public function broadcastAs(): string
    {
        return 'ticket.assigned';
    }

    /**
     * @return array
     */
    public function broadcastWith(): array
    {
        return [
            'ticket' => (new TicketResource(
                $this->ticket->load(['user', 'assigned', 'messages', 'latestMessage'])
                    ->loadCount([
                        'messages as unread_messages_count' => fn ($q) => $q
                            ->where('read', false)
                            ->where(fn ($q) => $q->whereNull('sender_id')->orWhere('sender_id', '!=', $this->ticket->assigned_id)),
                    ])
            ))->resolve(),
        ];
    }
}
