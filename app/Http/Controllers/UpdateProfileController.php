<?php

namespace App\Http\Controllers;

use App\Actions\UpdateProfileAction;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;

class UpdateProfileController extends Controller
{
    public function __invoke(UpdateProfileRequest $request, UpdateProfileAction $action): RedirectResponse
    {
        $emailChanged = $action->execute($request->user(), $request->validated());

        if ($emailChanged) {
            return redirect()->route('verification.notice')->with(
                'status',
                'We sent a verification link to '.$request->user()->email.'. Confirm it to keep using Materialistic.',
            );
        }

        return redirect()->route('profile')->with('status', 'Profile saved.');
    }
}
