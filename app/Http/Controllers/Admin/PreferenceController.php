<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PreferenceRequest;
use App\Support\Preferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PreferenceController extends Controller
{
    public function edit(): View
    {
        return view('preferences.edit', [
            'settings' => Preferences::all(),
            'payload' => Preferences::payload(),
        ]);
    }

    public function update(PreferenceRequest $request): RedirectResponse
    {
        Preferences::save($request->validated());

        return back()->with('status', 'Preferensi disimpan. Aplikasi memakainya saat dibuka berikutnya.');
    }
}
