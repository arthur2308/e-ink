<?php
// Creates a Seattle Transit plugin that polls OneBusAway for real-time
// Link light rail arrivals at Judkins Park and Bus 8 southbound at 23rd & Jackson.
//
// Usage: docker cp create-transit-plugin.php larapaper-app-1:/tmp/
//        docker exec larapaper-app-1 php /tmp/create-transit-plugin.php

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Plugin;
use App\Models\Playlist;
use Ramsey\Uuid\Uuid;

// ── configuration ──────────────────────────────────────────────────────────
// Polling URLs (one per line) — {{ api_key }} is resolved at fetch time
$pollingUrl = implode("\n", [
    'https://api.pugetsound.onebusaway.org/api/where/arrivals-and-departures-for-stop/40_E01-T1.json?key={{ api_key }}',
    'https://api.pugetsound.onebusaway.org/api/where/arrivals-and-departures-for-stop/40_E01-T2.json?key={{ api_key }}',
    'https://api.pugetsound.onebusaway.org/api/where/arrivals-and-departures-for-stop/1_12640.json?key={{ api_key }}',
]);

$uuid = Uuid::uuid4()->toString();

// ── Blade template ─────────────────────────────────────────────────────────
$markup = <<<'BLADE'
@props(['size' => 'full'])
@php
$now = time();
$minutesUntil = function($arrival) use ($now) {
    $depMs = ($arrival['predictedDepartureTime'] ?? 0) ?: ($arrival['scheduledDepartureTime'] ?? 0);
    if (!$depMs) return null;
    $mins = (int)(($depMs / 1000 - $now) / 60);
    return $mins >= 0 ? $mins : null;
};

$westArrivals = $data['IDX_0']['data']['entry']['arrivalsAndDepartures'] ?? [];
$westTimes = array_values(array_filter(array_map($minutesUntil, $westArrivals)));

$eastArrivals = $data['IDX_1']['data']['entry']['arrivalsAndDepartures'] ?? [];
$eastTimes = array_values(array_filter(array_map($minutesUntil, $eastArrivals)));

$busArrivals = $data['IDX_2']['data']['entry']['arrivalsAndDepartures'] ?? [];
$busTimes = array_values(array_filter(array_map(function($ad) use ($minutesUntil) {
    return ($ad['routeShortName'] ?? '') === '8' ? $minutesUntil($ad) : null;
}, $busArrivals)));

$updated = \Carbon\Carbon::createFromTimestampMs(
    $data['IDX_0']['currentTime'] ?? (now()->timestamp * 1000)
);
@endphp

<x-trmnl::view size="{{$size}}">
    <x-trmnl::layout>
        <x-trmnl::columns>
            <x-trmnl::column>
                <x-trmnl::richtext gapSize="small">
                    <x-trmnl::title>Train</x-trmnl::title>
                    <x-trmnl::content>
                        Westbound:<br/>
                        @forelse(array_slice($westTimes, 0, 2) as $min)
                            <x-trmnl::label>{{ $min }}min</x-trmnl::label>
                        @empty
                            <x-trmnl::label variant="gray-out">--</x-trmnl::label>
                        @endforelse
                        <br/>
                        Eastbound:<br/>
                        @forelse(array_slice($eastTimes, 0, 2) as $min)
                            <x-trmnl::label>{{ $min }}min</x-trmnl::label>
                        @empty
                            <x-trmnl::label variant="gray-out">--</x-trmnl::label>
                        @endforelse
                    </x-trmnl::content>
                </x-trmnl::richtext>
            </x-trmnl::column>
            <x-trmnl::column>
                <x-trmnl::richtext gapSize="small">
                    <x-trmnl::title>Bus 8</x-trmnl::title>
                    <x-trmnl::content>
                        23rd &amp; Jackson:<br/>
                        @forelse(array_slice($busTimes, 0, 3) as $min)
                            <x-trmnl::label>{{ $min }}min</x-trmnl::label>
                        @empty
                            <x-trmnl::label variant="gray-out">--</x-trmnl::label>
                        @endforelse
                    </x-trmnl::content>
                </x-trmnl::richtext>
            </x-trmnl::column>
        </x-trmnl::columns>
    </x-trmnl::layout>
    <x-trmnl::title-bar title="Seattle Transit" instance="as of {{$updated->format('g:i A')}}"/>
</x-trmnl::view>
BLADE;

// ── Custom fields schema ───────────────────────────────────────────────────
$configTemplate = [
    [
        'keyname' => 'api_key',
        'field_type' => 'text',
        'label' => 'OneBusAway API Key',
        'description' => 'Request a free key from oba_api_key@soundtransit.org',
        'placeholder' => 'your-api-key',
        'optional' => false,
    ],
];

// ── Create plugin ──────────────────────────────────────────────────────────
$plugin = Plugin::create([
    'uuid' => $uuid,
    'name' => 'Seattle Transit',
    'plugin_type' => 'recipe',
    'data_strategy' => 'polling',
    'polling_verb' => 'get',
    'polling_url' => $pollingUrl,
    'data_stale_minutes' => 1,
    'markup_language' => 'blade',
    'render_markup' => $markup,
    'configuration' => ['api_key' => ''],
    'configuration_template' => $configTemplate,
    'user_id' => 1,
    'no_bleed' => false,
    'dark_mode' => false,
]);
echo "Plugin created: uuid={$plugin->uuid} name={$plugin->name}\n";

// ── Add to device "ss" playlist ────────────────────────────────────────────
$playlist = Playlist::where('device_id', Device::where('name', 'ss')->value('id'))->first();
if ($playlist) {
    $item = $playlist->items()->create([
        'plugin_id' => $plugin->id,
        'sort_order' => $playlist->items()->count(),
    ]);
    echo "Added to playlist: item id={$item->id}\n";
} else {
    echo "No playlist found for device 'ss'.\n";
}
