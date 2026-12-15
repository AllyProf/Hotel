<?php

namespace App\Http\Controllers\Hotel\Ops;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelOpsApproval;
use App\Services\Ops\OpsApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpsApprovalController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private OpsApprovalService $approvals) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyPermission(['ops.approvals.view', 'ops.approvals.manage']), 403);
        $hotel = $this->currentHotel();
        $status = (string) $request->input('status', 'pending');
        $type = $request->input('type');

        return view('hotel.ops.approvals.index', [
            'hotel' => $hotel,
            'approvals' => $this->approvals->list($hotel, $status, $type ? (string) $type : null),
            'status' => $status,
            'type' => $type,
            'ui' => config('hotel_ops'),
        ]);
    }

    public function approve(Request $request, HotelOpsApproval $opsApproval): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('ops.approvals.manage'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($opsApproval, $hotel);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);
        $this->approvals->approve($hotel, $opsApproval, auth()->user(), $data['review_notes'] ?? null);

        return back()->with('success', 'Approval granted.');
    }

    public function reject(Request $request, HotelOpsApproval $opsApproval): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('ops.approvals.manage'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($opsApproval, $hotel);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);
        $this->approvals->reject($hotel, $opsApproval, auth()->user(), $data['review_notes'] ?? null);

        return back()->with('success', 'Approval rejected.');
    }
}