{{-- S3-25: activity heatmap. Inline SVG, no JavaScript; empty days have no class (level 0). Expects $heatmap from ActivityHeatmapService::forProfile(). --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/heatmap.css') }}">
@endpush

@php
    $hmWeeks = \App\Services\ActivityHeatmapService::weeks($heatmap['days']);
    $hmStep = 14;
    $hmLeft = 28;
    $hmTop = 16;
    $hmWidth = $hmLeft + count($hmWeeks) * $hmStep;
    $hmHeight = $hmTop + 7 * $hmStep;
    $hmSummary = trans_choice(':count activity in the last year|:count activities in the last year', $heatmap['total']);

    // One <use> per day, built as a single string so Blade adds no whitespace (NFR-2: SVG < 30 KB).
    $hmCells = '';
    foreach ($hmWeeks as $hmIndex => $hmWeek) {
        $hmCells .= '<g transform="translate('.($hmLeft + $hmIndex * $hmStep).')">';
        foreach ($hmWeek as $hmRow => $hmDay) {
            if ($hmDay === null) {
                continue;
            }
            $hmLevel = \App\Services\ActivityHeatmapService::level($hmDay['count']);
            $hmCells .= '<use href="#c" y="'.($hmTop + $hmRow * $hmStep).'"'.($hmLevel > 0 ? ' class="hm-l'.$hmLevel.'"' : '').'><title>'
                .e(trans_choice(':count activity on :date|:count activities on :date', $hmDay['count'], [
                    'date' => \Carbon\CarbonImmutable::parse($hmDay['date'])->translatedFormat('j M Y'),
                ]))
                .'</title></use>';
        }
        $hmCells .= '</g>';
    }

    // Month label above the week that holds the 1st of the month (never two labels closer than 3 weeks).
    $hmMonths = [];
    $hmLastLabel = -3;
    foreach ($hmWeeks as $hmIndex => $hmWeek) {
        foreach ($hmWeek as $hmDay) {
            if ($hmDay !== null && (str_ends_with($hmDay['date'], '-01') || ($hmIndex === 0 && $hmDay === collect($hmWeek)->filter()->first()))) {
                if ($hmIndex - $hmLastLabel >= 3) {
                    $hmMonths[$hmIndex] = \Carbon\CarbonImmutable::parse($hmDay['date'])->translatedFormat('M');
                    $hmLastLabel = $hmIndex;
                }
                break;
            }
        }
    }
@endphp

<section class="card heatmap" aria-labelledby="heatmap-heading">
    <div class="heatmap-head">
        <h2 id="heatmap-heading">{{ __('Activity') }}</h2>
        <p class="meta" style="margin:0;">{{ $hmSummary }}</p>
    </div>

    <div class="heatmap-scroll" tabindex="0" aria-label="{{ __('Activity heatmap, scroll sideways') }}">
        <svg class="heatmap-svg" viewBox="0 0 {{ $hmWidth }} {{ $hmHeight }}" role="img" aria-label="{{ $hmSummary }}" xmlns="http://www.w3.org/2000/svg">
            <defs><rect id="c" width="11" height="11" rx="2"/></defs>
            @foreach($hmMonths as $hmIndex => $hmMonth)
                <text x="{{ $hmLeft + $hmIndex * $hmStep }}" y="10">{{ $hmMonth }}</text>
            @endforeach
            <text x="0" y="{{ $hmTop + 9 }}">{{ __('Mon') }}</text>
            <text x="0" y="{{ $hmTop + 2 * $hmStep + 9 }}">{{ __('Wed') }}</text>
            <text x="0" y="{{ $hmTop + 4 * $hmStep + 9 }}">{{ __('Fri') }}</text>
            {!! $hmCells !!}
        </svg>
    </div>

    <p class="heatmap-legend" aria-hidden="true">
        <span>{{ __('Less') }}</span>
        @foreach(range(0, 4) as $hmLevel)
            <svg width="11" height="11" viewBox="0 0 11 11"><rect width="11" height="11" rx="2" class="hm-l{{ $hmLevel }}"/></svg>
        @endforeach
        <span>{{ __('More') }}</span>
    </p>
</section>
