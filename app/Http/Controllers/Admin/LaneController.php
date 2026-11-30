<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaneRequest;
use App\Models\Lane;
use App\Services\AuditService;

class LaneController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    public function index()
    {
        return view('admin.lanes', [
            'lanes' => Lane::withCount('shipments')->orderBy('code')->get(),
        ]);
    }

    public function update(LaneRequest $request, Lane $lane)
    {
        $before = $lane->only(['delay_threshold_hours', 'kpi', 'focus_exception']);
        $lane->update([
            'delay_threshold_hours' => $request->integer('delay_threshold_hours'),
            'kpi' => $request->input('kpi'),
            'focus_exception' => $request->input('focus_exception'),
            'description' => $request->input('description'),
        ]);
        $lane->is_active = $request->boolean('is_active', $lane->is_active);
        $lane->save();

        $this->audit->log('lane.updated', 'lane', $lane->id, [
            'code' => $lane->code,
            'before' => $before,
            'after' => $lane->only(['delay_threshold_hours', 'kpi', 'focus_exception']),
        ]);

        return back()->with('success', 'Lane configuration saved. Delay rules now use ' . $lane->delay_threshold_hours . ' h.');
    }
}
