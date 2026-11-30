<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateExceptionRequest;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptions)
    {
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception)
    {
        Gate::authorize('update', $exception);

        $this->exceptions->updateStatus($exception, $request->validated(), $request->user());

        return back()->with('success', 'Exception updated.');
    }
}
