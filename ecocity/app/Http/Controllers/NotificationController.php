<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->paginate(15)]);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        // поиск только среди своих: чужое уведомление даёт 404
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back()->with('status', 'Уведомление отмечено прочитанным.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Все уведомления отмечены прочитанными.');
    }
}
