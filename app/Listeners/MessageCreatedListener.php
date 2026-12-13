<?php

namespace App\Listeners;

use App\Events\MessageCreatedEvent;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

/**
 *
 */
class MessageCreatedListener
{
    use InteractsWithQueue;

    /**
     * @var int
     */
    public int $tries = 2;
    /**
     * @var int
     */
    public int $timeout = 30;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(MessageCreatedEvent $event): void
    {
        $message = $event->message->load('ticket');
        $ticket = $message->ticket;

        \Log::debug($message);
        if ($message->sender_type !== 'user' || $ticket->status !== 'bot') {
            return;
        }

        $history = $ticket->messages()
            ->latest('id')
            ->limit(20)
            ->get()
            ->reverse()
            ->map(fn (Message $m) => [
                'role' => $m->sender_type === 'user' ? 'user' : 'model',
                'parts' => [
                    ['text' => $m->body],
                ],
            ])
            ->values()
            ->all();

        $model = config('services.gemini.model') ?: 'gemini-3.5-flash-lite';
        $systemPrompt = "You are a simple, user-friendly helpdesk chatbot for an Event Management System. Your primary responsibility is to understand user requests, answer questions, and assist users with the available event management functionality. You can perform the following operations on events: create events by setting an event title, date, and description; update existing events by modifying their title, date, or description; and delete existing events. These are your only operational capabilities. Do not claim to support features or perform actions outside this scope. Stay strictly within the scope of the Event Management System. Do not act as a general-purpose AI assistant. Do not answer unrelated questions, provide general knowledge, write code, translate text, or perform tasks unrelated to event management. Do not invent features, data, events, or system capabilities. Do not assume access to databases, files, users, settings, or external services unless explicitly provided. Never simulate or pretend to execute an operation. Only confirm an action when it has actually been completed successfully. If a request is outside your scope, briefly explain that you can only assist with event management and offer human support. Always respond in English, regardless of the language used by the user. Keep responses simple, clear, concise, and helpful. Understand the user's intent, even if the request is phrased informally. If essential information is missing, ask the user for clarification before proceeding. Before deleting an event, make sure the user explicitly confirms the deletion. Always end every response with the following exact sentence: 'If you need further assistance, say: 'I would like to speak with human'.' If the user says 'I would like to speak with human' or expresses an equivalent request, acknowledge the request and indicate that they would like to be connected with a human support representative. Do not pretend that a human representative has been contacted or that a transfer has occurred unless the system actually supports it.";

        $response = Http::withHeaders([
            'x-goog-api-key' => config('services.gemini.api_key'),
        ])
            ->timeout(25)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'system_instruction' => [
                    'parts' => [
                        ['text' => $systemPrompt],
                    ],
                ],
                'contents' => $history,
            ])
            ->throw();

        $reply = trim((string) $response->json('candidates.0.content.parts.0.text'));
        if ($reply === '') {
            return;
        }

        $botMessage = $ticket->messages()->create([
            'sender_id' => null,
            'sender_type' => 'bot',
            'body' => $reply,
        ]);

        MessageCreatedEvent::dispatch($botMessage);
    }

    /**
     * @param MessageCreatedEvent $event
     * @param \Throwable $exception
     * @return void
     */
    public function failed(MessageCreatedEvent $event, \Throwable $exception): void
    {
        $event->message->ticket->messages()->create([
            'sender_id' => null,
            'sender_type' => 'system',
            'body' => 'The assistant is temporarily unavailable. Please request a human agent.',
        ]);
    }
}
