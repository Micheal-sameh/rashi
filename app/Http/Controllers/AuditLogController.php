<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user')
            ->orderBy('created_at', 'desc');

        // Filter by action
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        // Get unique model types for filter
        $rawModelTypes = AuditLog::select('model_type')->distinct()->pluck('model_type');

        // Filter by model type: resolve the (few) distinct stored class names
        // matching the input and use an exact IN lookup on the indexed model_type column.
        if ($request->filled('model_type')) {
            $needle = mb_strtolower($request->model_type);
            $matching = $rawModelTypes
                ->filter(fn ($type) => str_contains(mb_strtolower((string) $type), $needle))
                ->values();
            $query->whereIn('model_type', $matching);
        }

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
        }

        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
        }

        $auditLogs = $query->paginate(50);

        $modelTypes = $rawModelTypes
            ->map(function ($type) {
                return class_basename($type);
            })
            ->sort()
            ->values();

        // Get users who have audit logs
        $users = \App\Models\User::whereIn('id', function ($query) {
            $query->select('user_id')
                ->from('audit_logs')
                ->whereNotNull('user_id')
                ->distinct();
        })->orderBy('name')->get();

        return view('audit-logs.index', compact('auditLogs', 'modelTypes', 'users'));
    }

    public function show($id)
    {
        $auditLog = AuditLog::with('user')->findOrFail($id);

        return view('audit-logs.show', compact('auditLog'));
    }
}
