<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScheduleBlock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleBlockController
{
    public function index(Request $request): View
    {
        $scope = (string) $request->query('scope', 'upcoming');

        $blocks = ScheduleBlock::query()
            ->with('creator')
            ->when($scope === 'upcoming', fn ($query) => $query->whereDate('block_date', '>=', today()))
            ->when($scope === 'past', fn ($query) => $query->whereDate('block_date', '<', today()))
            ->orderBy('block_date')
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        return view('admin.schedule-blocks.index', compact('blocks', 'scope'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateBlock($request);
        $data['created_by'] = $request->user()->id;

        ScheduleBlock::create($data);

        return back()->with('success', 'Unavailable period added to the calendar.');
    }

    public function update(Request $request, ScheduleBlock $scheduleBlock): RedirectResponse
    {
        $scheduleBlock->update($this->validateBlock($request));

        return back()->with('success', 'Unavailable period updated.');
    }

    public function destroy(ScheduleBlock $scheduleBlock): RedirectResponse
    {
        $scheduleBlock->delete();

        return back()->with('success', 'Unavailable period removed.');
    }

    /**
     * @return array{block_date:string, start_time:string, end_time:string, reason:?string}
     */
    private function validateBlock(Request $request): array
    {
        return $request->validate([
            'block_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
