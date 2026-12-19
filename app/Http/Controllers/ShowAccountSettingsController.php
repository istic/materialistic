<?php

namespace App\Http\Controllers;

use App\Enums\Pronoun;
use App\Support\BookmarkletScript;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowAccountSettingsController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('account.settings', [
            'user' => $request->user(),
            'pronouns' => Pronoun::cases(),
            'bookmarklet' => BookmarkletScript::for(route('campaigns.create')),
        ]);
    }
}
