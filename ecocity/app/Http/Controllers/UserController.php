<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockUserRequest;
use App\Http\Requests\UserFilterRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\UserBlockService;
use App\Services\UserDirectoryService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(UserFilterRequest $request, UserDirectoryService $users): View
    {
        return view('users.index', ['users' => $users->query($request->validated())->paginate(15)->withQueryString()]);
    }

    public function export(UserFilterRequest $request, UserDirectoryService $users): StreamedResponse
    {
        $query = $users->query($request->validated());
        app(AuditService::class)->log($request->user(), 'export.users', new: ['filters' => $request->validated()]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Имя', 'Телефон', 'Email', 'Команда', 'Статус', 'Причина блокировки', 'Дата регистрации'], ';', '"', '');
            // защита от формул Excel
            $safe = fn (?string $v) => preg_match('/^[=+\-@]/', (string) $v) ? "\t$v" : (string) $v;

            foreach ($query->lazy(500) as $user) {
                $m = $user->memberships->first();
                fputcsv($out, array_map($safe, [
                    $user->name, Phone::format($user->phone), $user->email,
                    $m ? $m->team->name.($m->is_captain ? ' (Капитан)' : '') : '',
                    $user->is_blocked ? 'Заблокирован' : 'Активен', $user->blocked_reason,
                    $user->created_at->timezone(config('ecocity.display_timezone'))->format(config('ecocity.datetime_format')),
                ]), ';', '"', '');
            }
            fclose($out);
        }, 'users.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function block(BlockUserRequest $request, User $user, UserBlockService $service): RedirectResponse
    {
        Gate::authorize('block', $user);
        $service->block($user, $request->validated('reason'));

        return back()->with('status', 'Пользователь заблокирован.');
    }

    public function unblock(User $user, UserBlockService $service): RedirectResponse
    {
        Gate::authorize('block', $user);
        $service->unblock($user);

        return back()->with('status', 'Пользователь разблокирован.');
    }
}
