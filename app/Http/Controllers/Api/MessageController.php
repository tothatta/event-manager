<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Message\CreateMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Ticket;
use App\Services\Message\MessageService;

/**
 *
 */
class MessageController extends Controller
{
    /**
     * @param MessageService $messageService
     */
    public function __construct(private readonly MessageService $messageService) {}

    /**
     * @param CreateMessageRequest $request
     * @param Ticket $ticket
     * @return MessageResource
     */
    public function store(CreateMessageRequest $request, Ticket $ticket): MessageResource
    {
        $message = $this->messageService->store(
            $ticket,
            $request->validated(),
            $request->user()
        );

        return new MessageResource($message);
    }
}
