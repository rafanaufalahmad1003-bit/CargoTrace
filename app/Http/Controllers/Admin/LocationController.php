<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    public function index(Request $request)
    {
        $query = Location::withCount('originShipments')->orderBy('region')->orderBy('name');

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        return view('admin.locations', [
            'locations' => $query->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(LocationRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['code'] = strtoupper($data['code']);
        $data['region'] = strtoupper($data['region']);
        $location = Location::create($data);

        $this->audit->log('location.created', 'location', $location->id, ['code' => $location->code]);

        return back()->with('success', 'Location created.');
    }

    public function update(LocationRequest $request, Location $location)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', $location->is_active);
        $data['code'] = strtoupper($data['code']);
        $data['region'] = strtoupper($data['region']);
        $location->update($data);

        $this->audit->log('location.updated', 'location', $location->id, ['code' => $location->code]);

        return back()->with('success', 'Location updated.');
    }

    public function destroy(Location $location)
    {
        try {
            $location->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Location is used by shipments and cannot be deleted. Deactivate it instead.');
        }

        $this->audit->log('location.updated', 'location', $location->id, ['deleted' => true]);

        return back()->with('success', 'Location removed.');
    }
}
