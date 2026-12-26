<?php

namespace App\Http\Controllers;

use App\Actions\DeleteAccount;
use App\Http\Requests\AccountRequest;
use App\Http\Requests\DeleteAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Self-service for the signed-in user; no other account can be addressed here.
 */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(AccountRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->route('account.edit')->with('success', __('messages.account.updated'));
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccount $deleteAccount): RedirectResponse
    {
        $deleteAccount->handle($request->user());

        // A full logout would save the remember token, recreating the deleted user.
        Auth::logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', __('messages.account.deleted'));
    }
}
