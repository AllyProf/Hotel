<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\PlatformDemoLead;
use App\Services\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __construct(private PlatformSettingsService $platform) {}

    public function index(): View|RedirectResponse
    {
        if (auth()->check()) {
            return auth()->user()->isPlatformOwner()
                ? redirect()->route('dashboard')
                : redirect()->route('hotel.dashboard');
        }

        $appName = $this->platform->appName();
        $logoUrl = $this->platform->logoUrl();
        $brandColor = $this->platform->branding()['brand_color'] ?? '#940000';
        $brandDark = $this->platform->branding()['brand_color_dark'] ?? '#7a0000';
        $general = $this->platform->general();
        $supportEmail = $general['support_email'] ?? '';
        $supportPhone = $general['support_phone'] ?? '';
        $heroBg = $this->platform->loginBackgroundUrl()
            ?: asset('panel-assets/images/login-hotel-bg.jpg');
        $hotelsCount = Hotel::query()->count();
        $locales = config('hotel.locales', ['en' => 'English', 'sw' => 'Kiswahili']);

        return view('landing.index', compact(
            'appName',
            'logoUrl',
            'brandColor',
            'brandDark',
            'supportEmail',
            'supportPhone',
            'heroBg',
            'hotelsCount',
            'locales'
        ));
    }

    public function requestDemo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'hotel_name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        PlatformDemoLead::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'hotel_name' => $validated['hotel_name'],
            'city' => $validated['city'] ?? null,
            'country' => $validated['country'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'source' => 'landing',
            'status' => PlatformDemoLead::STATUS_NEW,
        ]);

        return redirect()
            ->to(route('home').'#demo')
            ->with('demo_success', __('Thanks — we will contact you shortly about a demo.'));
    }
}
