<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\PeriodRequest;
use App\Models\Event;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ReportService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(PeriodRequest $request, ReportService $reports): View
    {
        $today = now(config('ecocity.display_timezone'));
        $fromDay = $request->validated('from') ?: $today->copy()->subYear()->format('Y-m-d');
        $toDay = $request->validated('to') ?: $today->copy()->addYear()->format('Y-m-d');
        $from = $request->bound('from', $fromDay);
        $to = $request->bound('to', $toDay);

        return view('reports.index', [
            'fromDay' => $fromDay,
            'toDay' => $toDay,
            'statuses' => EventStatus::cases(),
            'directions' => $reports->byDirection($from, $to),
            'top' => $reports->topVolunteers($from, $to),
            'events' => Event::with('direction')->whereBetween('starts_at', [$from, $to])
                ->orderByDesc('starts_at')->orderByDesc('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function event(Event $event, ReportService $reports): View
    {
        Gate::authorize('viewAny', User::class);

        return view('reports.event', ['event' => $event->load('direction')] + $reports->event($event));
    }

    public function export(Request $request, Event $event, ReportService $reports, AuditService $audit): StreamedResponse
    {
        Gate::authorize('viewAny', User::class);
        $report = $reports->event($event);
        $audit->log($request->user(), 'export.event_report', $event);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            // защита от формул Excel
            $row = fn (array $cells) => fputcsv($out, array_map(
                fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "\t$v" : (string) $v, $cells
            ), ';', '"', '');

            $row(['Команда', 'Участник', 'Email', 'Телефон', 'Присутствие']);
            foreach ($report['registrations'] as $registration) {
                foreach ($registration->members as $member) {
                    $row([
                        $registration->team->name, $member->user->name, $member->user->email, Phone::format($member->user->phone),
                        $member->attended === null ? 'Не отмечено' : ($member->attended ? 'Присутствовал' : 'Отсутствовал'),
                    ]);
                }
            }
            $row([]);
            foreach ($report['totals'] as $label => $value) {
                $row([$label, $value === '—' ? '' : $value]);
            }
            fclose($out);
        }, "event-{$event->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
