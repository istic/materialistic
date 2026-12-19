<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GrantAdminAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GrantAdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class GrantAdminController extends Controller
{
    public function __invoke(GrantAdminRequest $request, User $user, GrantAdminAction $grantAdmin): RedirectResponse
    {
        $grantAdmin->execute($user);

        Log::info('admin role changed', ['actor' => $request->user()->id, 'target' => $user->id, 'granted' => true]);

        return redirect()->route('admin.users.index')->with('status', "{$user->name} is now an admin.");
    }
}
