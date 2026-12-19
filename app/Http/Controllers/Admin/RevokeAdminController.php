<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RevokeAdminAction;
use App\Exceptions\CannotRevokeOwnAdminException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RevokeAdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class RevokeAdminController extends Controller
{
    public function __invoke(RevokeAdminRequest $request, User $user, RevokeAdminAction $revokeAdmin): RedirectResponse
    {
        try {
            $revokeAdmin->execute($request->user(), $user);
        } catch (CannotRevokeOwnAdminException $e) {
            return back()->withErrors(['user' => $e->getMessage()]);
        }

        Log::info('admin role changed', ['actor' => $request->user()->id, 'target' => $user->id, 'granted' => false]);

        return redirect()->route('admin.users.index')->with('status', "{$user->name} is no longer an admin.");
    }
}
