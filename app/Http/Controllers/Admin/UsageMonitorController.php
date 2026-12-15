<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PlatformInsightsService;
use Illuminate\View\View;

class UsageMonitorController extends Controller
{
    public function __construct(private PlatformInsightsService $insights) {}

    public function index(): View
    {
        $rows = $this->insights->usageRows();
        $nearLimit = collect($rows)->filter(function (array $row) {
            return ($row['rooms_pct'] ?? 0) >= 80 || ($row['users_pct'] ?? 0) >= 80;
        })->count();

        return view('admin.usage.index', compact('rows', 'nearLimit'));
    }
}
