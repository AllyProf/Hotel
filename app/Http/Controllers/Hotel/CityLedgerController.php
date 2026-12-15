<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\HotelCompany;
use App\Services\CityLedgerService;
use App\Services\HotelLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CityLedgerController extends Controller
{
    public function __construct(
        private CityLedgerService $ledger,
        private HotelLogService $logs,
    ) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $workspace = $this->ledger->workspace($hotel);

        return view('hotel.pms.city-ledger.index', [
            'hotel' => $hotel,
            'workspace' => $workspace,
        ]);
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();

        $validated = $request->validate([
            'hotel_company_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $company = HotelCompany::query()
            ->where('hotel_id', $hotel->id)
            ->findOrFail($validated['hotel_company_id']);

        $entry = $this->ledger->postPayment(
            $hotel,
            $company,
            (float) $validated['amount'],
            $validated['description'] ?? null,
            $validated['reference'] ?? null,
            auth()->user(),
        );

        $this->logs->record($hotel, [
            'action_type' => 'City Ledger Payment',
            'details' => 'Recorded company payment '.$entry->amount.' for '.$company->name.'.',
        ]);

        return redirect()
            ->route('hotel.city-ledger.index')
            ->with('success', __('Company payment recorded. :company balance is now :balance.', [
                'company' => $company->name,
                'balance' => number_format($this->ledger->companyBalance($hotel, $company), 2),
            ]));
    }
}
