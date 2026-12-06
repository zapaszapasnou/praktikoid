<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\StatsService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(StatsService $stats): View
    {
        $upcoming = fn (string $status, int $limit) => Event::with('direction')->where('status', $status)
            ->where('starts_at', '>', now())->orderBy('starts_at')->limit($limit)->get();
        $events = $upcoming('registration_open', 3);

        if ($events->count() < 3) {
            $events = $events->concat($upcoming('registration_closed', 3 - $events->count()));
        }

        return view('home', ['events' => $events, 'cta' => $this->cta(), 'stats' => $stats->get()]);
    }

    public function about(StatsService $stats): View
    {
        return view('about', [
            'directions' => Direction::withCount(['events' => fn ($q) => $q->where('status', '!=', 'draft')])->get(),
            'stats' => $stats->get(),
        ]);
    }

    public function sitemap(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (['/', '/about', '/events', '/volunteer'] as $path) {
            $xml .= '<url><loc>'.e(url($path)).'</loc></url>';
        }
        foreach (Event::where('status', '!=', 'draft')->orderBy('id')->get(['id', 'updated_at']) as $event) {
            $xml .= '<url><loc>'.e(url("/events/{$event->id}")).'</loc><lastmod>'.$event->updated_at->toAtomString().'</lastmod></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (['/users', '/applications', '/profile', '/teams', '/notifications', '/reports', '/audit', '/login', '/register'] as $path) {
            $lines[] = "Disallow: $path";
        }
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** @return array{0: string, 1: string} */
    private function cta(): array
    {
        $user = auth()->user();
        if (! $user) {
            return ['/volunteer', 'Стать волонтёром'];
        }
        $teamId = $user->memberships()->whereNull('left_at')->value('team_id');
        if (! $teamId) {
            return $user->can('viewAny', $user::class) ? ['/events', 'Мероприятия'] : ['/teams', 'Найти команду'];
        }
        $next = EventRegistration::where('team_id', $teamId)->where('event_registrations.status', '!=', 'cancelled')
            ->join('events', 'events.id', '=', 'event_registrations.event_id')
            ->where('events.starts_at', '>', now())->where('events.status', '!=', 'cancelled')
            ->orderBy('events.starts_at')->value('events.id');

        return $next ? ["/events/$next", 'Ближайшее мероприятие команды'] : ['/events', 'Мероприятия'];
    }
}
