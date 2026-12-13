<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Ticket;
use App\Models\User;

Broadcast::channel('ticket.{ticketId}', function (User $user, int $ticketId) {
    $ticket = Ticket::find($ticketId);
    if (! $ticket) {
        return false;
    }
    return $ticket->user_id === $user->id
        || $ticket->assigned_id === $user->id
        || $user->isSuperAdmin();
});

Broadcast::channel('user.{id}', function (User $user, int $id) {
    return $user->id === $id;
});
