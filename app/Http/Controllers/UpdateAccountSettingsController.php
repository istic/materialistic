<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountSettingsRequest;
use Illuminate\Http\RedirectResponse;

class UpdateAccountSettingsController extends Controller
{
    public function __invoke(UpdateAccountSettingsRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->route('account.settings')->with('status', 'Settings saved.');
    }
}
