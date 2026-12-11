<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LibrarySettingRequest;
use App\Models\LibrarySetting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/Settings/Index', [
            'settings' => LibrarySetting::current(),
        ]);
    }

    public function update(LibrarySettingRequest $request): RedirectResponse
    {
        $settings = LibrarySetting::current();
        $settings->update($request->validated());

        $this->activity->log(
            $request->user(),
            'settings.updated',
            'Updated the library borrowing and fine policies.',
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Library settings saved.',
        ]);
    }
}
