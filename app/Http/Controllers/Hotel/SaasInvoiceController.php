<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Services\HotelSaasInvoiceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaasInvoiceController extends Controller
{
    public function __construct(private HotelSaasInvoiceService $invoices) {}

    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $ui = $this->invoices->uiConfig();

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => (string) $request->query('status', ''),
            'from_date' => (string) $request->query('from_date', ''),
            'to_date' => (string) $request->query('to_date', ''),
            'per_page' => (int) $request->query('per_page', $ui['default_per_page'] ?? 20),
        ];

        return view('hotel.invoices.index', [
            'hotel' => $hotel,
            'ui' => $ui,
            'filters' => $filters,
            'summary' => $this->invoices->summaryForHotel($hotel),
            'invoices' => $this->invoices->paginateForHotel($hotel, $filters),
        ]);
    }

    public function show(int $invoice): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $record = $this->invoices->findForHotel($hotel, $invoice);

        return view('hotel.invoices.show', [
            'hotel' => $hotel,
            'ui' => $this->invoices->uiConfig(),
            'invoice' => $record,
        ]);
    }

    public function print(int $invoice): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $record = $this->invoices->findForHotel($hotel, $invoice);

        return view('hotel.invoices.print', [
            'hotel' => $hotel,
            'ui' => $this->invoices->uiConfig(),
            'invoice' => $record,
        ]);
    }
}
