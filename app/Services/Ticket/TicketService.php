<?php

namespace App\Services\Ticket;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 *
 */
class TicketService
{
    /**
     * @param  array{status?: string|null, per_page?: int|string|null}  $filters
     */
    public function list(array $filters, User $user): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 15);

        $query = Ticket::query()
            ->with(['user', 'assigned', 'messages', 'latestMessage'])
            ->withCount([
                'messages as unread_messages_count' => fn (Builder $query) => $query
                    ->where('read', false)
                    ->where("sender_id", '!=', $user->id),
            ]);

        if (! $user->isSuperAdmin()) {
            $query->where('user_id', $user->id);
        }

        return $query
            ->when(! empty($status), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * @param User $user
     * @return Ticket
     */
    public function store(User $user): Ticket
    {
        /** @var Ticket $ticket */
        $ticket = $user->tickets()->create([
            'status' => 'bot',
        ]);

        return $ticket->load(['user', 'assigned']);
    }

    public function markAsRead(Ticket $ticket, User $user): void
    {
        abort_unless(
            $ticket->user_id === $user->id || $ticket->assigned_id === $user->id || $user->isSuperAdmin(),
            403
        );

        $ticket->messages()
            ->where('read', false)
            ->where(fn (Builder $query) => $query
                ->whereNull('sender_id')
                ->orWhere('sender_id', '!=', $user->id)
            )
            ->update(['read' => true]);
    }
}
