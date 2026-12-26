<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('update', Setting::class);

        return view('settings.edit', ['settings' => Setting::values()]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        Setting::store($request->validated());

        return redirect()->route('settings.edit')->with('success', __('messages.settings.updated'));
    }
}
