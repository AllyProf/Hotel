<?php

namespace App\Http\Controllers;

use App\Services\Auth\SessionInvalidationService;
use App\Services\StaffProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing(['hotel', 'hotelRole', 'department', 'branch']);

        return view('profile.edit', [
            'user' => $user,
            'isHotelUser' => $user->hotel_id && ! $user->isPlatformOwner(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hotel = $user->hotel;

        $passwordRules = ['nullable', 'confirmed'];
        if ($hotel && ! $user->isPlatformOwner()) {
            $passwordRules = app(StaffProfileService::class)->passwordValidationRules($hotel, true, false);
        } else {
            $passwordRules[] = Password::defaults();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'phone_country_code' => ['nullable', 'string', 'max:8'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => $passwordRules,
            'two_factor_enabled' => ['nullable', 'boolean'],
            'notification_preferences' => ['nullable', 'array'],
            'notification_preferences.email_ops' => ['nullable', 'boolean'],
            'notification_preferences.email_security' => ['nullable', 'boolean'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->phone_country_code = $validated['phone_country_code'] ?? null;

        if ($hotel && ! $user->isPlatformOwner()) {
            $user->two_factor_enabled = $request->boolean('two_factor_enabled');
            $prefs = $user->notification_preferences ?? [];
            $user->notification_preferences = array_merge($prefs, [
                'email_ops' => $request->boolean('notification_preferences.email_ops'),
                'email_security' => $request->boolean('notification_preferences.email_security'),
            ]);
        }

        $passwordChanged = ! empty($validated['password']);
        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        if ($passwordChanged) {
            app(SessionInvalidationService::class)->invalidateUser($user, $request->session()->getId());
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', __('Profile updated successfully.'));
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ]);

        $disk = Storage::disk('public');
        $oldPath = $user->avatar_path;

        $path = $validated['avatar']->store('avatars/'.$user->id, 'public');
        $user->avatar_path = $path;
        $user->save();

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $path && $disk->exists($oldPath)) {
            $disk->delete($oldPath);
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', __('Profile picture updated.'));
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $disk = Storage::disk('public');

        if (is_string($user->avatar_path) && $user->avatar_path !== '' && $disk->exists($user->avatar_path)) {
            $disk->delete($user->avatar_path);
        }

        $user->avatar_path = null;
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', __('Profile picture removed.'));
    }
}