<?php

namespace App\Services\Event;

use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 *
 */
class EventService
{
    /**
     * @param  array{title?: string|null, event_date?: string|null, per_page?: int|string|null}  $filters
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $title = isset($filters['title']) ? trim((string) $filters['title']) : '';
        $eventDate = $filters['event_date'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 15);

        $query = Event::query()
            ->with('user');

        if(!auth()->user()->isSuperAdmin()) {
            $query->where("user_id", auth()->id());
        }

        return $query->when($title !== '', function (Builder $query) use ($title): void {
                $query->where('title', 'like', '%'.$title.'%');
            })
            ->when(! empty($eventDate), function (Builder $query) use ($eventDate): void {
                $query->whereDate('event_date', $eventDate);
            })
            ->orderBy('event_date')
            ->paginate($perPage);
    }

    /**
     * @param  array{title: string, event_date: string, description?: string|null}  $data
     */
    public function store(array $data, User $user): Event
    {
        /** @var Event $event */
        $event = $user->events()->create($data);

        return $event->load('user');
    }

    public function show(Event $event, User $user): Event
    {
        abort_unless($event->user_id === $user->id, 403);

        return $event->load('user');
    }

    /**
     * @param  array{title: string, event_date: string, description?: string|null}  $data
     */
    public function update(Event $event, array $data, User $user): Event
    {
        abort_unless($event->user_id === $user->id, 403);

        $event->update($data);

        return $event->refresh()->load('user');
    }

    public function delete(Event $event, User $user): void
    {
        abort_unless($event->user_id === $user->id, 403);

        $event->delete();
    }
}
