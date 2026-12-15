<?php

namespace App\Http\Controllers\Hotel\Ops;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelOpsTask;
use App\Services\Ops\OpsTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OpsTaskController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private OpsTaskService $tasks) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyPermission(['ops.tasks.view', 'ops.tasks.manage']), 403);
        $hotel = $this->currentHotel();
        $status = (string) $request->input('status', 'open');
        $filter = match ($status) {
            'done' => HotelOpsTask::STATUS_COMPLETED,
            'all' => 'all',
            default => HotelOpsTask::STATUS_PENDING,
        };

        return view('hotel.ops.tasks.index', [
            'hotel' => $hotel,
            'tasks' => $this->tasks->list($hotel, $filter),
            'status' => $status,
            'staffOptions' => $hotel->users()->orderBy('name')->get(['id', 'name']),
            'ui' => config('hotel_ops'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('ops.tasks.manage'), 403);
        $hotel = $this->currentHotel();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'department' => ['nullable', 'string', 'max:64'],
            'priority' => ['nullable', Rule::in(array_keys(config('hotel_ops.task_priorities', [])))],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('hotel_id', $hotel->id)],
            'due_at' => ['nullable', 'date'],
        ]);

        $this->tasks->create($hotel, $data, auth()->user());

        return redirect()->route('hotel.ops.tasks.index')->with('success', 'Ops task created.');
    }

    public function assign(Request $request, HotelOpsTask $opsTask): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('ops.tasks.manage'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($opsTask, $hotel);
        $data = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('hotel_id', $hotel->id)],
        ]);
        $this->tasks->assign($hotel, $opsTask, $data['assigned_to'] ?? null, auth()->user());

        return back()->with('success', 'Task assignment updated.');
    }

    public function complete(Request $request, HotelOpsTask $opsTask): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('ops.tasks.manage'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($opsTask, $hotel);
        $data = $request->validate(['completion_notes' => ['nullable', 'string', 'max:2000']]);
        $this->tasks->complete($hotel, $opsTask, $data['completion_notes'] ?? null);

        return back()->with('success', 'Task marked completed.');
    }
}