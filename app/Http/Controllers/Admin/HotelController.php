<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\Plan;
use App\Models\PlatformDemoLead;
use App\Models\User;
use App\Services\HotelSettingsService;
use App\Services\PlatformActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HotelController extends Controller
{
    public function __construct(
        private PlatformActivityLogger $activity,
        private HotelSettingsService $hotelSettings,
    ) {}

    public function index(): View
    {
        $hotels = Hotel::with(['creator', 'plan', 'adminUser'])
            ->withCount('branches')
            ->latest()
            ->paginate(10);

        return view('admin.hotels.index', compact('hotels'));
    }

    public function create(Request $request): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $lead = null;
        if ($request->filled('lead_id')) {
            $lead = PlatformDemoLead::query()->find($request->integer('lead_id'));
        }

        return view('admin.hotels.create', compact('plans', 'lead'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'tin' => ['nullable', 'string', 'max:50'],
            'phone_country_code' => ['nullable', 'string', 'max:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'size:2'],
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('is_active', true)],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'lead_id' => ['nullable', 'integer', 'exists:platform_demo_leads,id'],
        ]);

        $phone = trim(($validated['phone_country_code'] ?? '').ltrim($validated['phone'] ?? '', '0'));

        $hotel = DB::transaction(function () use ($validated, $request, $phone) {
            $hotel = Hotel::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'tin' => $validated['tin'] ?? null,
                'phone' => $phone !== '' ? $phone : null,
                'phone_country_code' => $validated['phone_country_code'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'],
                'country' => $validated['country'],
                'country_code' => strtoupper($validated['country_code']),
                'plan_id' => $validated['plan_id'],
                'status' => Hotel::STATUS_ACTIVE,
                'created_by' => $request->user()->id,
            ]);

            $admin = new User([
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'],
            ]);
            $admin->role = User::ROLE_HOTEL_ADMIN;
            $admin->hotel_id = $hotel->id;
            $admin->is_active = true;
            $admin->save();

            if (! empty($validated['lead_id'])) {
                PlatformDemoLead::query()->whereKey($validated['lead_id'])->update([
                    'status' => PlatformDemoLead::STATUS_CONVERTED,
                    'converted_hotel_id' => $hotel->id,
                ]);
            }

            return $hotel;
        });

        $this->hotelSettings->ensureDefaults($hotel);
        $this->activity->log('hotel.created', 'Created hotel '.$hotel->name, $hotel, $hotel);

        return redirect()
            ->route('admin.hotels.index')
            ->with('success', 'Hotel account created successfully.');
    }
}
