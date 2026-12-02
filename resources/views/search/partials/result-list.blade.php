{{-- Result rows. Every text goes through SearchHighlight::mark(), which escapes first (S4-16 BR-2, UI-1). --}}
<ul class="search-list">
    @foreach($items as $item)
        <li>
            <a class="search-row" href="{{ $item['url'] }}">
                @if($item['image'])
                    <img class="search-thumb" src="{{ $item['image'] }}" alt="" loading="lazy" width="36" height="54">
                @else
                    <span class="search-thumb search-thumb-icon" aria-hidden="true">@include('partials.icon', ['name' => $icon])</span>
                @endif
                <span class="search-text">
                    <span class="search-title">{{ \App\Support\SearchHighlight::mark($item['title'], $query) }}</span>
                    @if($item['subtitle'])
                        <span class="search-sub">{{ $item['subtitle'] }}</span>
                    @endif
                </span>
            </a>
        </li>
    @endforeach
</ul>
