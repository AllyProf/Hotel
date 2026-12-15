<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Services\HotelSecurityReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends SecurityController
{
    public function __construct(private HotelSecurityReportService $reports) {}

    public function index(Request $request): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewReports', $hotel);

        $from = Carbon::parse($request->input('from', now()->subDays(30)->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', now()->toDateString()))->endOfDay();

        return view('hotel.security.reports.index', [
            'hotel' => $hotel,
            'summary' => $this->reports->summarize($hotel, $from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }
}