<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __construct(private PlatformSettingsService $platform) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $destination = $request->session()->pull('login.welcome_to');
        if (! is_string($destination) || $destination === '') {
            $destination = $user->isPlatformOwner()
                ? route('dashboard')
                : route('hotel.dashboard');
        }

        // Only show splash once per successful sign-in.
        if (! $request->session()->pull('login.welcome', false)) {
            return redirect()->to($destination);
        }

        $branding = $this->platform->branding();
        $platformName = $this->platform->appName();
        $platformLogo = $this->platform->logoUrl();
        $brandColor = $branding['brand_color'] ?? '#940000';

        $isPlatform = $user->isPlatformOwner();
        $hotel = $isPlatform ? null : $user->hotel;
        $displayName = $isPlatform
            ? $platformName
            : ($hotel?->display_name ?: $hotel?->name ?: $platformName);
        $logoUrl = $isPlatform
            ? $platformLogo
            : ($hotel?->logoUrl() ?: $platformLogo);

        return view('auth.welcome', [
            'destination' => $destination,
            'displayName' => $displayName,
            'logoUrl' => $logoUrl,
            'brandColor' => $brandColor,
            'initial' => mb_strtoupper(mb_substr($displayName, 0, 1)),
            'greeting' => $isPlatform ? __('Opening your platform…') : __('Opening your hotel…'),
        ]);
    }
}
