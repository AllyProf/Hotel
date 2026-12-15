<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\PlanCapabilityService;
use App\Services\PlanFeatureService;
use App\Services\PlatformActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(
        private PlanFeatureService $features,
        private PlanCapabilityService $capabilities,
        private PlatformActivityLogger $activity,
    ) {}

    public function index(): View
    {
        $plans = Plan::withCount('hotels')->orderBy('sort_order')->get();

        return view('admin.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('admin.plans.create', [
            'featureOptions' => $this->features->all(),
            'capabilityGroups' => $this->capabilities->grouped(),
            'selectedCapabilities' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePlan($request);
        $validated['features'] = array_values($validated['features'] ?? []);
        $validated['capabilities'] = array_values($validated['capabilities'] ?? []);
        $validated['is_active'] = $request->boolean('is_active', true);

        $plan = Plan::create($validated);
        $this->activity->log('plan.created', 'Created plan '.$plan->name, null, $plan);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', 'Subscription plan created successfully.');
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.edit', [
            'plan' => $plan,
            'featureOptions' => $this->features->all(),
            'capabilityGroups' => $this->capabilities->grouped(),
            'selectedCapabilities' => $plan->enabledCapabilityKeys(),
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $this->validatePlan($request, $plan->id);
        $validated['features'] = array_values($validated['features'] ?? []);
        $validated['capabilities'] = array_values($validated['capabilities'] ?? []);
        $validated['is_active'] = $request->boolean('is_active');

        $plan->update($validated);
        $this->activity->log('plan.updated', 'Updated plan '.$plan->name, null, $plan);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', 'Subscription plan updated successfully.');
    }

    /** @return array<string, mixed> */
    private function validatePlan(Request $request, ?int $planId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'max_rooms' => ['required', 'integer', 'min:0'],
            'max_users' => ['required', 'integer', 'min:0'],
            'max_branches' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in($this->features->keys())],
            'capabilities' => ['nullable', 'array'],
            'capabilities.*' => ['string', Rule::in($this->capabilities->keys())],
        ]);
    }
}
