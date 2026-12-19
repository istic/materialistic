<?php

namespace App\Http\Controllers;

use App\Actions\ListCurrencyCodesAction;
use App\Enums\Pronoun;
use App\Support\BookmarkletScript;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowProfileController extends Controller
{
    public function __invoke(Request $request, ListCurrencyCodesAction $currencies): View
    {
        $user = $request->user();

        return view('profile', [
            'user' => $user,
            'pronouns' => Pronoun::cases(),
            'currencies' => $currencies->execute($user->home_currency),
            'passkeyCount' => $user->passkeys()->count(),
            'bookmarklet' => BookmarkletScript::for(route('campaigns.create')),
        ]);
    }
}
