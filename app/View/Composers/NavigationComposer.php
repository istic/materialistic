<?php

namespace App\View\Composers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Prepares the app navbar: which item is current, and the deadline toggle's label.
 */
class NavigationComposer
{
    public function __construct(private Request $request) {}

    public function compose(View $view): void
    {
        $sections = [
            ['label' => 'Stats', 'icon' => 'stats', 'route' => 'stats', 'matches' => ['stats']],
            ['label' => 'Campaigns', 'icon' => 'list', 'route' => 'pledges.index', 'matches' => ['pledges.*']],
            ['label' => 'By Category', 'icon' => 'book', 'route' => 'breakdown.category', 'matches' => ['breakdown.category']],
            ['label' => 'Monthly Spend', 'icon' => 'calendar', 'route' => 'breakdown.month', 'matches' => ['breakdown.month']],
            ['label' => 'Lateness', 'icon' => 'time', 'route' => 'breakdown.lateness', 'matches' => ['breakdown.lateness']],
        ];
        $profile = ['label' => 'Profile', 'icon' => 'user', 'route' => 'profile', 'matches' => ['profile', 'profile.*']];

        $view->with([
            'navSections' => array_map($this->prepare(...), $sections),
            'navProfile' => $this->prepare($profile),
            'navToggleLabel' => $this->request->session()->get('reasonable_mode', false) ? 'Using reasonable times' : 'Using original times',
        ]);
    }

    /**
     * @param  array{label: string, icon: string, route: string, matches: list<string>}  $item
     * @return array{label: string, icon: string, url: string, current: bool}
     */
    private function prepare(array $item): array
    {
        return [
            'label' => $item['label'],
            'icon' => $item['icon'],
            'url' => route($item['route']),
            'current' => $this->request->routeIs(...$item['matches']),
        ];
    }
}
