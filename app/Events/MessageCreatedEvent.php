<?php

namespace App\Events;

use App\Http\Resources\MessageResource;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 *
 */
class MessageCreatedEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public readonly Message $message)
    {
        //
    }

    /**
     * @return PrivateChannel[]
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('ticket.'.$this->message->ticket_id),
        ];
    }

    /**
     * @return string
     */
    public function broadcastAs(): string
    {
        return 'message.created';
    }

    /**
     * @return array
     */
    public function broadcastWith(): array
    {
        return [
            'message' => (new MessageResource($this->message->load('sender')))->resolve(),
        ];
    }
}
