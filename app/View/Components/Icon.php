<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

class Icon extends Component
{
    /**
     * Each name needs a matching `.glyphicon-<name>::before` rule in resources/css/app.css.
     *
     * @var list<string>
     */
    public const array NAMES = ['stats', 'list', 'book', 'calendar', 'time', 'user', 'log-out', 'ok', 'remove', 'gift', 'edit'];

    public function __construct(public string $name)
    {
        if (! in_array($name, self::NAMES, true)) {
            throw new InvalidArgumentException("Unknown icon [{$name}]");
        }
    }

    public function render(): View
    {
        return view('components.icon');
    }
}
