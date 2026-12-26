<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LifecycleController extends Controller
{
    /**
     * List every device with its operational life, the soonest to retire first.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Device::class);

        return view('lifecycle.index', [
            'devices' => Device::with('lab')
                ->visibleTo($request->user())
                ->orderByRaw('retires_on is null')
                ->orderBy('retires_on')
                ->orderBy('id')
                ->paginate(15),
        ]);
    }
}
