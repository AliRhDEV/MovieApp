@props(['icon' => 'film', 'title', 'text' => null, 'action' => null])

{{-- One empty state for every list page (S4-18 FR-1, UI-1). $action is ['label' => ..., 'url' => ...]. --}}
<div {{ $attributes->class(['empty-state']) }}>
    <span class="empty-icon">@include('partials.icon', ['name' => $icon])</span>
    <p class="empty-title">{{ $title }}</p>
    @if($text)
        <p>{{ $text }}</p>
    @endif
    {{ $slot }}
    @if($action)
        <a class="btn btn-primary empty-action" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
    @endif
</div>
