<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * The `email` field accepts an email address or a username.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $login = $request->string('email')->toString();
        $password = $request->string('password')->toString();
        $credentials = [str_contains($login, '@') ? 'email' : 'username' => $login, 'password' => $password];

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->is_active, $request->boolean('remember'))) {
            $user = Auth::getLastAttempted();
            $isInactive = $user !== null && ! $user->is_active && Hash::check($password, $user->password);

            throw ValidationException::withMessages(['email' => __($isInactive ? 'auth.inactive' : 'auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
