<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelLinenBatch;
use App\Services\Linen\LinenBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LinenBatchController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private LinenBatchService $linen) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyPermission(['linen.manage', 'hk.manage']), 403);
        $hotel = $this->currentHotel();
        $status = (string) $request->input('status', 'all');

        return view('hotel.linen.index', [
            'hotel' => $hotel,
            'batches' => $this->linen->list($hotel, $status),
            'status' => $status,
            'statuses' => config('hotel_ops.linen_batch_statuses', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['linen.manage', 'hk.manage']), 403);
        $hotel = $this->currentHotel();
        $data = $request->validate([
            'source_location' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'string', 'max:64'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->linen->collect($hotel, $data, auth()->user());

        return back()->with('success', 'Linen batch collected.');
    }

    public function advance(HotelLinenBatch $batch): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['linen.manage', 'hk.manage']), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($batch, $hotel);

        $flow = [
            HotelLinenBatch::STATUS_COLLECTED => HotelLinenBatch::STATUS_WASHING,
            HotelLinenBatch::STATUS_WASHING => HotelLinenBatch::STATUS_INSPECTION,
            HotelLinenBatch::STATUS_INSPECTION => HotelLinenBatch::STATUS_READY,
            HotelLinenBatch::STATUS_READY => HotelLinenBatch::STATUS_DISTRIBUTED,
        ];

        $next = $flow[$batch->status] ?? null;
        abort_unless($next, 422);

        $this->linen->advanceStatus($hotel, $batch, $next);

        return back()->with('success', 'Batch moved to '.$next.'.');
    }
}