<?php

namespace App\Http\Controllers;

use App\Actions\UpdatePasswordAction;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;

class UpdatePasswordController extends Controller
{
    public function __invoke(UpdatePasswordRequest $request, UpdatePasswordAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated('password'));

        return redirect()->route('profile')->with('status', 'Password changed.');
    }
}
