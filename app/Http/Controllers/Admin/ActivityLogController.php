<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\PlatformActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = $this->filteredQuery($request)->paginate(30)->withQueryString();
        $actions = PlatformActivityLog::query()->distinct()->orderBy('action')->pluck('action');
        $hotels = Hotel::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.activity-logs.index', compact('logs', 'actions', 'hotels'));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request);
        $filename = 'platform-audit-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['occurred_at', 'action', 'summary', 'actor', 'impersonator', 'hotel', 'ip', 'request_id']);
            $query->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $log) {
                    fputcsv($out, [
                        optional($log->occurred_at ?? $log->created_at)->toDateTimeString(),
                        $log->action,
                        $log->summary,
                        $log->user?->email ?? $log->user?->name,
                        $log->impersonator?->email ?? $log->impersonator?->name,
                        $log->hotel?->name,
                        $log->ip_address,
                        $log->request_id,
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = PlatformActivityLog::query()
            ->with(['user', 'hotel', 'impersonator'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }
        if ($request->filled('hotel_id')) {
            $query->where('hotel_id', (int) $request->input('hotel_id'));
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
                $builder->where('summary', 'like', $q)->orWhere('action', 'like', $q);
            });
        }

        return $query;
    }
}
