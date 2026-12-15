<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\HotelSaasInvoice;
use App\Models\PlatformDemoLead;
use App\Models\PlatformSupportTicket;
use App\Services\PlatformInsightsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private PlatformInsightsService $insights) {}

    public function index(): View
    {
        $hotelsCount = Hotel::count();
        $activeHotelsCount = Hotel::where('status', Hotel::STATUS_ACTIVE)->count();
        $openTickets = PlatformSupportTicket::query()
            ->whereIn('status', [PlatformSupportTicket::STATUS_OPEN, PlatformSupportTicket::STATUS_PENDING])
            ->count();
        $newLeads = PlatformDemoLead::query()
            ->where('status', PlatformDemoLead::STATUS_NEW)
            ->count();
        $overdueBilling = (float) HotelSaasInvoice::query()
            ->where('status', 'overdue')
            ->sum('total');
        $usageNearLimit = collect($this->insights->usageRows())->filter(function (array $row) {
            return ($row['rooms_pct'] ?? 0) >= 80 || ($row['users_pct'] ?? 0) >= 80;
        })->count();

        return view('dashboard.index', compact(
            'hotelsCount',
            'activeHotelsCount',
            'openTickets',
            'newLeads',
            'overdueBilling',
            'usageNearLimit'
        ));
    }
}
