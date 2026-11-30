<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class CarrierController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    public function index()
    {
        return view('admin.carriers', [
            'carriers' => Carrier::withCount('shipments')->orderBy('name')->get(),
        ]);
    }

    public function store(CarrierRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $carrier = Carrier::create($data);

        $this->audit->log('carrier.created', 'carrier', $carrier->id, ['name' => $carrier->name]);

        return back()->with('success', 'Carrier created.');
    }

    public function update(CarrierRequest $request, Carrier $carrier)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', $carrier->is_active);
        $data['code'] = strtoupper($data['code']);
        $carrier->update($data);

        $this->audit->log('carrier.updated', 'carrier', $carrier->id, ['name' => $carrier->name]);

        return back()->with('success', 'Carrier updated.');
    }

    public function destroy(Carrier $carrier)
    {
        try {
            $carrier->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Carrier is linked to existing shipments and cannot be deleted. Deactivate it instead.');
        }

        $this->audit->log('carrier.updated', 'carrier', $carrier->id, ['deleted' => true]);

        return back()->with('success', 'Carrier removed.');
    }
}
