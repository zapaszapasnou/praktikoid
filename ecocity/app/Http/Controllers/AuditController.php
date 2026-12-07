<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(PeriodRequest $request): View
    {
        $user = $request->validated('user');

        $logs = AuditLog::with('user')
            ->when($user === 'system', fn ($q) => $q->whereNull('user_id'))
            ->when($user && $user !== 'system', fn ($q) => $q->where('user_id', $user))
            ->when($request->validated('type'), fn ($q, $type) => $q->where('subject_type', $type))
            ->when($request->validated('action'), fn ($q, $action) => $q->where('action', $action))
            ->when($request->bound('from'), fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($request->bound('to'), fn ($q, $to) => $q->where('created_at', '<=', $to))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'actors' => User::whereIn('id', AuditLog::select('user_id'))->orderBy('name')->get(['id', 'name', 'email']),
            'types' => AuditService::TYPES,
            'actions' => AuditService::ACTIONS,
        ]);
    }
}
