<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): RedirectResponse
    {
        Auth::login(User::create($request->validated())->refresh());
        $request->session()->regenerate();

        return redirect()->intended('/teams');
    }

    public function login(LoginRequest $request, LoginService $service): RedirectResponse
    {
        $service->login($request->validated('email'), $request->validated('password'), $request->boolean('remember'), $request->ip());
        $request->session()->regenerate();

        return redirect()->intended('/teams');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
