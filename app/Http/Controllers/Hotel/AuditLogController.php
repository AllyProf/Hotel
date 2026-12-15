<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $events = $this->filteredQuery($hotel->id, $request)
            ->paginate(30)
            ->withQueryString();

        return view('hotel.audit-logs.index', [
            'hotel' => $hotel,
            'events' => $events,
            'eventNames' => $this->distinctColumn($hotel->id, 'event'),
            'categories' => $this->distinctColumn($hotel->id, 'category'),
            'actors' => User::query()
                ->where('hotel_id', $hotel->id)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $query = $this->filteredQuery($hotel->id, $request);

        $filename = 'hotel-audit-'.$hotel->id.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'occurred_at', 'event', 'category', 'summary', 'subject',
                'actor', 'impersonator', 'ip', 'request_id',
            ]);

            $query->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $event) {
                    fputcsv($out, [
                        optional($event->occurred_at)->toDateTimeString(),
                        $event->event,
                        $event->category,
                        $event->summary,
                        $event->subject_display,
                        $event->actor?->email ?? $event->actor?->name,
                        $event->impersonator?->email ?? $event->impersonator?->name,
                        $event->ip_address,
                        $event->request_id,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(int $hotelId, Request $request): Builder
    {
        $query = HotelAuditEvent::query()
            ->where('hotel_id', $hotelId)
            ->with(['actor', 'impersonator', 'branch'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($request->filled('event')) {
            $query->where('event', $request->string('event'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('actor_user_id')) {
            $query->where('actor_user_id', (int) $request->input('actor_user_id'));
        }
        if ($request->boolean('impersonated')) {
            $query->whereNotNull('impersonator_user_id');
        }
        if ($request->filled('from')) {
            $query->whereDate('occurred_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('occurred_at', '<=', $request->input('to'));
        }
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function ($builder) use ($q) {
                $builder->where('summary', 'like', $q)
                    ->orWhere('event', 'like', $q)
                    ->orWhere('subject_display', 'like', $q);
            });
        }

        return $query;
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    private function distinctColumn(int $hotelId, string $column)
    {
        return HotelAuditEvent::query()
            ->where('hotel_id', $hotelId)
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column);
    }
}
