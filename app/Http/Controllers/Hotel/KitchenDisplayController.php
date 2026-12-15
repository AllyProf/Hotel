<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelPosOrder;
use App\Services\Pos\KitchenDisplayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenDisplayController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private KitchenDisplayService $kitchen) {}

    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('pos.kitchen'), 403);
        $hotel = $this->currentHotel();
        $orders = $this->kitchen->openKitchenOrders($hotel);
        $columns = collect(config('hotel_ops.kitchen_statuses', []))->keys();

        return view('hotel.pos.kitchen', [
            'hotel' => $hotel,
            'orders' => $orders,
            'columns' => $columns,
        ]);
    }

    public function updateStatus(Request $request, HotelPosOrder $order): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('pos.kitchen'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($order, $hotel);
        $data = $request->validate([
            'kitchen_status' => ['required', Rule::in(array_keys(config('hotel_ops.kitchen_statuses', [])))],
        ]);
        $this->kitchen->updateKitchenStatus($hotel, $order, $data['kitchen_status'], auth()->user());

        return back()->with('success', 'Kitchen status updated.');
    }
}