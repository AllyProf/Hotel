<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformDemoLead;
use App\Models\Plan;
use App\Services\PlatformActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DemoLeadController extends Controller
{
    public function __construct(private PlatformActivityLogger $activity) {}

    public function index(Request $request): View
    {
        $query = PlatformDemoLead::query()->with(['convertedHotel', 'creator'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function ($b) use ($q) {
                $b->where('name', 'like', $q)
                    ->orWhere('email', 'like', $q)
                    ->orWhere('hotel_name', 'like', $q);
            });
        }

        $leads = $query->paginate(25)->withQueryString();
        $statuses = PlatformDemoLead::statuses();

        return view('admin.demo-leads.index', compact('leads', 'statuses'));
    }

    public function create(): View
    {
        return view('admin.demo-leads.create', [
            'statuses' => PlatformDemoLead::statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['created_by'] = $request->user()->id;
        $lead = PlatformDemoLead::query()->create($validated);

        $this->activity->log('demo_lead.created', 'Created demo lead '.$lead->name, null, $lead);

        return redirect()->route('admin.demo-leads.index')->with('success', __('Demo lead saved.'));
    }

    public function edit(PlatformDemoLead $demo_lead): View
    {
        return view('admin.demo-leads.edit', [
            'lead' => $demo_lead,
            'statuses' => PlatformDemoLead::statuses(),
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, PlatformDemoLead $demo_lead): RedirectResponse
    {
        $demo_lead->update($this->validated($request));
        $this->activity->log('demo_lead.updated', 'Updated demo lead '.$demo_lead->name, null, $demo_lead);

        return redirect()->route('admin.demo-leads.index')->with('success', __('Demo lead updated.'));
    }

    public function destroy(PlatformDemoLead $demo_lead): RedirectResponse
    {
        $name = $demo_lead->name;
        $demo_lead->delete();
        $this->activity->log('demo_lead.deleted', 'Deleted demo lead '.$name);

        return back()->with('success', __('Demo lead deleted.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'hotel_name' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(array_keys(PlatformDemoLead::statuses()))],
            'notes' => ['nullable', 'string', 'max:5000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);
    }
}
