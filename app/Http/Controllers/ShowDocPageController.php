<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ShowDocPageController extends Controller
{
    private const TITLES = [
        'about' => 'About',
        'colophon' => 'Colophon',
        'cookies' => 'Cookies',
        'terms' => 'Terms & Privacy',
    ];

    /** The route constraint limits $page to the keys of TITLES. */
    public function __invoke(string $page): View
    {
        return view('docs.show', [
            'page' => $page,
            'title' => self::TITLES[$page],
            'analytics' => filled(config('services.matomo.url')),
        ]);
    }
}
