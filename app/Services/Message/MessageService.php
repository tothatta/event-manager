<?php

namespace App\Services\Message;

use App\Events\MessageCreatedEvent;
use App\Events\TicketAssignedEvent;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;

/**
 *
 */
class MessageService
{
    /**
     * @param array{body: string} $data
     */
    public function store(Ticket $ticket, array $data, User $user): Message
    {
        abort_unless(
            $ticket->user_id === $user->id || $ticket->assigned_id === $user->id || $user->isSuperAdmin(),
            403
        );

        $senderType = $ticket->user_id === $user->id ? 'user' : 'agent';
        $read = empty($ticket->assigned) ? 1 : 0;

        /** @var Message $message */
        $message = $ticket->messages()->create([
            'sender_id' => $user->id,
            'sender_type' => $senderType,
            'body' => $data['body'],
            'read' => $read,
        ]);

        if ($data['body'] == 'I would like to speak with human' && empty($ticket->assigned_id)) {
            $superAdmin = User::whereHas('role', function ($query) {
                $query->where('name', 'SuperAdmin');
            })->first();

            $ticket->update([
                'assigned_id' => empty($superAdmin) ? null : $superAdmin->id,
                'status' => 'assigned'
            ]);

            $messageText = 'Your ticket has been assigned to: ' . $superAdmin->name . '.';

            /** @var Message $message */
            $message = $ticket->messages()->create([
                'sender_id' => $user->id,
                'sender_type' => $senderType,
                'body' => $messageText,
                'read' => 0,
            ]);

            TicketAssignedEvent::dispatch($ticket);
        } else {
            MessageCreatedEvent::dispatch($message);
        }

        return $message->load('sender');
    }
}
