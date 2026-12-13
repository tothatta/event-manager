<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\CreateEventRequest;
use App\Http\Requests\Event\ListEventsRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\Event\EventService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 *
 */
class EventController extends Controller
{
    /**
     * @param EventService $eventService
     */
    public function __construct(private readonly EventService $eventService) {}

    /**
     * @param ListEventsRequest $request
     * @return AnonymousResourceCollection
     */
    public function index(ListEventsRequest $request): AnonymousResourceCollection
    {
        return EventResource::collection(
            $this->eventService->list($request->validated())
        );
    }

    /**
     * @param CreateEventRequest $request
     * @return EventResource
     */
    public function store(CreateEventRequest $request): EventResource
    {
        $event = $this->eventService->store(
            $request->validated(),
            $request->user()
        );

        return new EventResource($event);
    }

    /**
     * @param Request $request
     * @param Event $event
     * @return EventResource
     */
    public function show(Request $request, Event $event): EventResource
    {
        return new EventResource(
            $this->eventService->show($event, $request->user())
        );
    }

    /**
     * @param UpdateEventRequest $request
     * @param Event $event
     * @return EventResource
     */
    public function update(UpdateEventRequest $request, Event $event): EventResource
    {
        return new EventResource(
            $this->eventService->update($event, $request->validated(), $request->user())
        );
    }

    public function destroy(Request $request, Event $event): Response
    {
        $this->eventService->delete($event, $request->user());

        return response()->noContent();
    }
}
