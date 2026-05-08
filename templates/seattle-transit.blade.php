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
