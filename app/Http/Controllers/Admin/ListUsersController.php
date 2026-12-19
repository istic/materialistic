<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class ListUsersController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.users', [
            'users' => User::query()
                ->with('roles')
                ->withCount('pledges')
                ->latest()
                ->latest('id')
                ->paginate(25),
        ]);
    }
}
