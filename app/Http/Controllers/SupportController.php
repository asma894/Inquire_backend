<?php

namespace App\Http\Controllers;

use App\Events\SupportMessageSent;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    private function can(string $permission): bool
    {
        $user = auth()->user();

        return $user->isSuperAdmin() || $user->hasPermissionTo($permission);
    }

    public function index(Request $request)
    {
        abort_unless($this->can('support.view'), 403);

        $query = SupportTicket::with(['user', 'assignedAdmin', 'latestMessage'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->where('is_read', false)
                    ->whereHas('sender', fn ($u) => $u->where('signup_method', '!=', 'admin')
                        ->where('role', '!=', 'superadmin'));
            }]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('search')) {
            $query->where('subject', 'like', '%'.$request->search.'%')
                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$request->search.'%'));
        }

        $tickets = $query->orderByDesc('updated_at')->paginate(20)->withQueryString();

        $totalOpen = SupportTicket::where('status', 'open')->count();
        $totalInProgress = SupportTicket::where('status', 'in_progress')->count();
        $totalClosed = SupportTicket::where('status', 'closed')->count();
        $totalUnread = SupportMessage::where('is_read', false)
            ->whereHas('sender', fn ($u) => $u->where('signup_method', '!=', 'admin')
                ->where('role', '!=', 'superadmin'))
            ->count();

        return view('pages.support.index', compact(
            'tickets', 'totalOpen', 'totalInProgress', 'totalClosed', 'totalUnread'
        ));
    }

    public function show(SupportTicket $ticket)
    {
        abort_unless($this->can('support.view'), 403);

        $ticket->load(['user', 'assignedAdmin', 'messages.sender']);

        $ticket->messages()
            ->where('is_read', false)
            ->whereHas('sender', fn ($u) => $u->where('signup_method', '!=', 'admin')
                ->where('role', '!=', 'superadmin'))
            ->update(['is_read' => true]);

        $admins = User::where(fn ($q) => $q->where('role', 'superadmin')
            ->orWhere('signup_method', 'admin'))
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('pages.support.show', compact('ticket', 'admins'));
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        abort_unless($this->can('support.reply'), 403);

        $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $message = SupportMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => auth()->id(),
            'body' => $request->body,
            'is_read' => false,
        ]);

        $message->load('sender');

        broadcast(new SupportMessageSent($message));

        NotificationService::dispatch('admin_replied', [
            'ticket_id' => $ticket->id,
            'ticket_subject' => $ticket->subject,
        ]);

        if ($ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Reply sent.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        abort_unless($this->can('support.close'), 403);

        $request->validate(['status' => ['required', 'in:open,in_progress,closed']]);

        $ticket->update([
            'status' => $request->status,
            'closed_at' => $request->status === 'closed' ? now() : null,
        ]);

        return back()->with('success', 'Ticket status updated.');
    }

    public function assign(Request $request, SupportTicket $ticket)
    {
        abort_unless($this->can('support.reply'), 403);

        $request->validate(['assigned_to' => ['nullable', 'exists:users,id']]);
        $ticket->update(['assigned_to' => $request->assigned_to]);

        return back()->with('success', 'Ticket assigned.');
    }

    public function poll(Request $request, SupportTicket $ticket)
    {
        abort_unless($this->can('support.view'), 403);

        $after = (int) $request->query('after', 0);

        $messages = $ticket->messages()
            ->where('id', '>', $after)
            ->with('sender')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'body' => $m->body,
                'sender' => $m->sender->name,
                'sender_id' => $m->sender_id,
                'is_admin' => $m->sender->role === 'superadmin' || $m->sender->signup_method === 'admin',
                'created_at' => $m->created_at->format('M d, H:i'),
            ]);

        $ticket->messages()
            ->where('id', '>', $after)
            ->where('is_read', false)
            ->whereHas('sender', fn ($q) => $q->where('signup_method', '!=', 'admin')
                ->where('role', '!=', 'superadmin'))
            ->update(['is_read' => true]);

        return response()->json(['messages' => $messages]);
    }

    public function destroy(SupportTicket $ticket)
    {
        abort_unless($this->can('support.delete'), 403);

        $ticket->delete();

        return redirect()->route('support.index')->with('success', 'Ticket deleted.');
    }
}
