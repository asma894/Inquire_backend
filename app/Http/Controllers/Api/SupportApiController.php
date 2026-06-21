<?php

namespace App\Http\Controllers\Api;

use App\Events\SupportMessageSent;
use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tickets = SupportTicket::where('user_id', auth()->id())
            ->withCount(['messages as unread_count' => function ($q) {
                $q->where('is_read', false)
                    ->whereHas('sender', fn ($u) => $u->where('signup_method', 'admin')
                        ->orWhere('role', 'superadmin'));
            }])
            ->with(['latestMessage'])
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'data' => $tickets->map(fn ($t) => [
                'id' => $t->id,
                'subject' => $t->subject,
                'status' => $t->status,
                'priority' => $t->priority,
                'unread_count' => $t->unread_count,
                'created_at' => $t->created_at->toISOString(),
                'updated_at' => $t->updated_at->toISOString(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'contact_id' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where('role', 'superadmin')->where('status', 'active'),
            ],
        ]);

        $ticket = SupportTicket::create([
            'user_id' => auth()->id(),
            'assigned_to' => $validated['contact_id'] ?? null,
            'subject' => $validated['subject'],
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'open',
        ]);

        $message = SupportMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => auth()->id(),
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $message->load('sender');
        broadcast(new SupportMessageSent($message));

        NotificationService::dispatch('new_support_message', [
            'ticket_id' => $ticket->id,
            'ticket_subject' => $ticket->subject,
            'sender_name' => auth()->user()->name,
            'sender_admin_id' => auth()->user()->admin_id,
        ]);

        return response()->json(['data' => ['id' => $ticket->id]], 201);
    }

    public function messages(SupportTicket $ticket): JsonResponse
    {
        if ($ticket->user_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $ticket->load('messages.sender');

        $ticket->messages()
            ->where('is_read', false)
            ->whereHas('sender', fn ($u) => $u->where('signup_method', 'admin')
                ->orWhere('role', 'superadmin'))
            ->update(['is_read' => true]);

        return response()->json([
            'data' => [
                'ticket' => [
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'status' => $ticket->status,
                    'priority' => $ticket->priority,
                ],
                'messages' => $ticket->messages->map(fn ($m) => [
                    'id' => $m->id,
                    'body' => $m->body,
                    'is_mine' => $m->sender_id === auth()->id(),
                    'sender' => $m->sender->name,
                    'created_at' => $m->created_at->toISOString(),
                ]),
            ],
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        if ($ticket->user_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($ticket->status === 'closed') {
            return response()->json(['message' => 'Ticket is closed.'], 422);
        }

        $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $message = SupportMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => auth()->id(),
            'body' => $request->body,
            'is_read' => false,
        ]);

        $message->load('sender');
        broadcast(new SupportMessageSent($message));

        NotificationService::dispatch('new_support_message', [
            'ticket_id' => $ticket->id,
            'ticket_subject' => $ticket->subject,
            'sender_name' => auth()->user()->name,
            'sender_admin_id' => auth()->user()->admin_id,
        ]);

        $ticket->touch();

        return response()->json([
            'data' => [
                'id' => $message->id,
                'body' => $message->body,
                'is_mine' => true,
                'sender' => auth()->user()->name,
                'created_at' => $message->created_at->toISOString(),
            ],
        ], 201);
    }
}
