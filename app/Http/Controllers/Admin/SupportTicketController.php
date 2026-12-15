<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\PlatformSupportTicket;
use App\Models\PlatformSupportTicketReply;
use App\Models\User;
use App\Services\PlatformActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(private PlatformActivityLogger $activity) {}

    public function index(Request $request): View
    {
        $query = PlatformSupportTicket::query()
            ->with(['hotel', 'assignee'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function ($b) use ($q) {
                $b->where('subject', 'like', $q)
                    ->orWhere('ticket_no', 'like', $q)
                    ->orWhere('requester_email', 'like', $q);
            });
        }

        $tickets = $query->paginate(25)->withQueryString();

        return view('admin.support-tickets.index', [
            'tickets' => $tickets,
            'statuses' => PlatformSupportTicket::statuses(),
            'priorities' => PlatformSupportTicket::priorities(),
        ]);
    }

    public function create(): View
    {
        return view('admin.support-tickets.create', [
            'hotels' => Hotel::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => PlatformSupportTicket::statuses(),
            'priorities' => PlatformSupportTicket::priorities(),
            'owners' => User::query()->where('role', User::ROLE_PLATFORM_OWNER)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hotel_id' => ['nullable', 'integer', 'exists:hotels,id'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(array_keys(PlatformSupportTicket::priorities()))],
            'requester_name' => ['nullable', 'string', 'max:255'],
            'requester_email' => ['nullable', 'email', 'max:255'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ticket = PlatformSupportTicket::query()->create([
            ...$validated,
            'ticket_no' => $this->nextTicketNo(),
            'status' => PlatformSupportTicket::STATUS_OPEN,
            'created_by' => $request->user()->id,
        ]);

        $hotel = $ticket->hotel_id ? Hotel::query()->find($ticket->hotel_id) : null;
        $this->activity->log('support_ticket.created', 'Opened ticket '.$ticket->ticket_no, $hotel, $ticket);

        return redirect()->route('admin.support-tickets.show', $ticket)->with('success', __('Ticket created.'));
    }

    public function show(PlatformSupportTicket $support_ticket): View
    {
        $support_ticket->load(['hotel', 'assignee', 'creator', 'replies.user']);

        return view('admin.support-tickets.show', [
            'ticket' => $support_ticket,
            'statuses' => PlatformSupportTicket::statuses(),
            'priorities' => PlatformSupportTicket::priorities(),
            'owners' => User::query()->where('role', User::ROLE_PLATFORM_OWNER)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, PlatformSupportTicket $support_ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(PlatformSupportTicket::statuses()))],
            'priority' => ['required', Rule::in(array_keys(PlatformSupportTicket::priorities()))],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $support_ticket->fill($validated);
        if (in_array($validated['status'], [PlatformSupportTicket::STATUS_RESOLVED, PlatformSupportTicket::STATUS_CLOSED], true)) {
            $support_ticket->resolved_at = $support_ticket->resolved_at ?? now();
        } else {
            $support_ticket->resolved_at = null;
        }
        $support_ticket->save();

        $this->activity->log(
            'support_ticket.updated',
            'Updated ticket '.$support_ticket->ticket_no,
            $support_ticket->hotel,
            $support_ticket,
            $validated
        );

        return back()->with('success', __('Ticket updated.'));
    }

    public function reply(Request $request, PlatformSupportTicket $support_ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        PlatformSupportTicketReply::query()->create([
            'platform_support_ticket_id' => $support_ticket->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        if ($support_ticket->status === PlatformSupportTicket::STATUS_OPEN) {
            $support_ticket->update(['status' => PlatformSupportTicket::STATUS_PENDING]);
        }

        $this->activity->log('support_ticket.replied', 'Replied on ticket '.$support_ticket->ticket_no, $support_ticket->hotel, $support_ticket);

        return back()->with('success', __('Reply added.'));
    }

    private function nextTicketNo(): string
    {
        do {
            $no = 'SUP-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (PlatformSupportTicket::query()->where('ticket_no', $no)->exists());

        return $no;
    }
}
