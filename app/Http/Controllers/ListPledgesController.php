<?php

namespace App\Http\Controllers;

use App\Enums\Delivered;
use App\Http\Requests\ListPledgesRequest;
use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;

class ListPledgesController
{
    private const SITE_ICONS = ['kickstarter', 'indiegogo', 'fig'];

    public function __invoke(ListPledgesRequest $request, CurrencyConversionService $converter): View
    {
        $user = $request->user();
        $status = $request->validated('status') ?? 'waiting';
        $status = $status === 'delivered' ? 'complete' : $status;
        $reasonable = (bool) $request->session()->get('reasonable_mode', false);
        $home = $user->home_currency ?? 'USD';

        $counts = $user->pledges()
            ->selectRaw('delivered, count(*) as total')
            ->groupBy('delivered')
            ->pluck('total', 'delivered');

        $rows = $user->pledges()
            ->with('campaign')
            ->when($status === 'waiting', fn ($query) => $query->inProgress())
            ->when($status === 'complete', fn ($query) => $query->delivered())
            ->when($status === 'failed', fn ($query) => $query->failed())
            ->get()
            ->sortBy(fn (Pledge $pledge) => $pledge->campaign->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->map(function (Pledge $pledge) use ($converter, $home, $reasonable): array {
                $campaign = $pledge->campaign;
                $value = $pledge->valueIn($home, $converter);

                return [
                    'pledge' => $pledge,
                    'name' => $campaign->name,
                    'url' => preg_match('#^https?://#i', (string) $campaign->url) ? $campaign->url : null,
                    'site' => $campaign->site,
                    'icon' => in_array($campaign->site, self::SITE_ICONS, true)
                        ? Vite::asset("resources/images/sites/{$campaign->site}.png")
                        : null,
                    'status' => $pledge->status($reasonable)->label(),
                    'concluded' => $campaign->date_end?->toDateString() ?? '-',
                    'deadline' => $pledge->deadline($reasonable)?->toDateString() ?? '-',
                    'value' => $value === null ? '-' : number_format($value, 2),
                ];
            })
            ->values();

        $count = fn (Delivered ...$states): int => (int) collect($states)->sum(fn (Delivered $state) => $counts[$state->value] ?? 0);

        return view('pledges.index', [
            'rows' => $rows,
            'status' => $status,
            'tabs' => [
                'waiting' => ['icon' => 'time', 'label' => 'Waiting ('.$count(Delivered::No, Delivered::Partially).')'],
                'complete' => ['icon' => 'ok', 'label' => 'Complete ('.$count(Delivered::Yes).')'],
                'failed' => ['icon' => 'remove', 'label' => 'Failed ('.$count(Delivered::Failed).')'],
            ],
            'home' => $home,
            'reasonable' => $reasonable,
        ]);
    }
}
