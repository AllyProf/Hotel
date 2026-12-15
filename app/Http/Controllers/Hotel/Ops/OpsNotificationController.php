<?php

namespace App\Http\Controllers\Hotel\Ops;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelOpsNotification;
use App\Services\Ops\OpsNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpsNotificationController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private OpsNotificationService $notifications) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyPermission(['dashboard.view', 'ops.tasks.view', 'ops.tasks.manage']), 403);
        $hotel = $this->currentHotel();
        $user = auth()->user();

        return view('hotel.ops.notifications.index', [
            'hotel' => $hotel,
            'notifications' => $this->notifications->listForUser($user, $hotel),
            'unread_count' => $this->notifications->unreadCountFor($user, $hotel),
        ]);
    }

    public function markRead(HotelOpsNotification $opsNotification): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['dashboard.view', 'ops.tasks.view', 'ops.tasks.manage']), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($opsNotification, $hotel);
        $this->notifications->markRead(auth()->user(), $hotel, $opsNotification);

        return back()->with('success', __('Notification marked as read.'));
    }

    public function markAllRead(): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['dashboard.view', 'ops.tasks.view', 'ops.tasks.manage']), 403);
        $hotel = $this->currentHotel();
        $count = $this->notifications->markAllRead(auth()->user(), $hotel);

        return back()->with('success', __(':count notification(s) marked as read.', ['count' => $count]));
    }
}