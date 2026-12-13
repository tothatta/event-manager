<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\CreateTicketRequest;
use App\Http\Requests\Ticket\ListTicketsRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\Ticket\TicketService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 *
 */
class TicketController extends Controller
{
    /**
     * @param TicketService $ticketService
     */
    public function __construct(private readonly TicketService $ticketService) {}

    /**
     * @param ListTicketsRequest $request
     * @return AnonymousResourceCollection
     */
    public function index(ListTicketsRequest $request): AnonymousResourceCollection
    {
        return TicketResource::collection(
            $this->ticketService->list($request->validated(), $request->user())
        );
    }

    /**
     * @param CreateTicketRequest $request
     * @return TicketResource
     */
    public function store(CreateTicketRequest $request): TicketResource
    {
        $ticket = $this->ticketService->store($request->user());

        return new TicketResource($ticket);
    }

    /**
     * @param Request $request
     * @param Ticket $ticket
     * @return Response
     */
    public function markAsRead(Request $request, Ticket $ticket): Response
    {
        $this->ticketService->markAsRead($ticket, $request->user());

        return response()->noContent();
    }
}
