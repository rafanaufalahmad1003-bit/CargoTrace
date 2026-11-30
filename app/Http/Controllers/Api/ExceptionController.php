<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use App\Support\Domain;
use App\Support\Presenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptions)
    {
    }

    public function index(Request $request)
    {
        $query = ShipmentException::query()
            ->whereHas('shipment', fn ($shipment) => $shipment->visibleTo($request->user()))
            ->with(['shipment', 'creator', 'resolver']);

        if ($status = $request->query('status')) {
            if ($status === 'OPEN') {
                $query->where('status', '!=', 'RESOLVED');
            } elseif (in_array($status, Domain::EXCEPTION_STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        if ($severity = $request->query('severity')) {
            if (in_array($severity, Domain::SEVERITIES, true)) {
                $query->where('severity', $severity);
            }
        }

        if ($type = $request->query('type')) {
            if (in_array($type, Domain::EXCEPTION_TYPES, true)) {
                $query->where('type', $type);
            }
        }

        if ($shipmentId = $request->query('shipment_id')) {
            $query->where('shipment_id', (int) $shipmentId);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $paginator = $query->latest('detected_at')->paginate($perPage)->withQueryString();

        $items = $paginator->getCollection()
            ->map(fn (ShipmentException $exception) => Presenter::exception($exception))
            ->values();

        return response()->json(Presenter::paginated($paginator, $items));
    }

    public function show(Request $request, ShipmentException $exception)
    {
        Gate::authorize('view', $exception);

        return response()->json([
            'data' => Presenter::exception($exception->load(['shipment', 'creator', 'resolver'])),
        ]);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception)
    {
        Gate::authorize('update', $exception);

        $this->exceptions->updateStatus($exception, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Exception ' . Domain::exceptionStatusLabel($exception->fresh()->status) . '.',
            'data' => Presenter::exception($exception->fresh()->load(['shipment', 'creator', 'resolver'])),
        ]);
    }
}
