<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }

        if ($entity = $request->query('entity_type')) {
            $query->where('entity_type', $entity);
        }

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('entity_type', 'like', "%{$search}%")
                    ->orWhere('meta', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($from = $request->query('date_from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('date_to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return view('admin.audit', [
            'logs' => $query->paginate(25)->withQueryString(),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type'),
            'filters' => $request->only(['action', 'entity_type', 'q', 'date_from', 'date_to']),
        ]);
    }
}
