{{--
    Vertical bar chart in inline SVG (S3-21), no chart library.
    $title: visible heading · $bars: [label => value] · $unit: word for the screen-reader table.
    $chartKey: stable id for the heading (S3-31: the title is translated, so it cannot be used to build the id).
    Colours come from the theme through the .chart-* CSS classes; the highest bar gets .is-max.
--}}
@php
    $max = max(1, max($bars ?: [0]));
    $count = max(1, count($bars));
    $width = 36 * $count;
    $height = 140;
    $chartId = 'chart-'.($chartKey ?? \Illuminate\Support\Str::slug($title));
    $peak = max($bars ?: [0]);
@endphp
<figure class="chart-card card">
    <figcaption class="chart-head"><h2 id="{{ $chartId }}">{{ $title }}</h2></figcaption>

    <svg class="bar-chart" viewBox="0 0 {{ $width }} {{ $height + 34 }}" role="img" aria-labelledby="{{ $chartId }}" preserveAspectRatio="xMidYMid meet">
        <line class="chart-baseline" x1="0" x2="{{ $width }}" y1="{{ $height + 14 }}" y2="{{ $height + 14 }}"></line>
        @foreach($bars as $label => $value)
            @php
                $barHeight = $value > 0 ? max(3, round($value / $max * $height)) : 0;
                $x = $loop->index * 36 + 6;
            @endphp
            <rect class="chart-track-bar" x="{{ $x }}" y="14" width="24" height="{{ $height }}" rx="5"></rect>
            <rect class="chart-bar {{ $value > 0 && $value === $peak ? 'is-max' : '' }}" x="{{ $x }}" y="{{ $height - $barHeight + 14 }}" width="24" height="{{ $barHeight }}" rx="5"></rect>
            @if($value > 0)
                <text class="chart-value" x="{{ $x + 12 }}" y="{{ $height - $barHeight + 10 }}" text-anchor="middle">{{ $value }}</text>
            @endif
            <text class="chart-label" x="{{ $x + 12 }}" y="{{ $height + 30 }}" text-anchor="middle">{{ $label }}</text>
        @endforeach
    </svg>

    {{-- The same numbers for screen readers (UI-2). --}}
    <table class="sr-only">
        <caption>{{ $title }}</caption>
        <tr><th scope="col">{{ $labelHeading ?? __('Label') }}</th><th scope="col">{{ $unit }}</th></tr>
        @foreach($bars as $label => $value)
            <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
        @endforeach
    </table>
</figure>
