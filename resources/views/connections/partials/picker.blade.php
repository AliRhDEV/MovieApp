{{--
    One person picker (S4-24 FR-1): a text box with suggestions from the search (S4-16, people only).
    The chosen person's TMDB id goes into the hidden field; public/js/connections-graph.js does the rest.
--}}
<div class="cx-picker" data-picker="{{ $key }}">
    <label for="cx-input-{{ $key }}">{{ $label }}</label>
    <input id="cx-input-{{ $key }}" type="text" autocomplete="off" maxlength="60" data-picker-input
           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="cx-list-{{ $key }}" aria-activedescendant=""
           placeholder="{{ __('Search an actor') }}">
    <input type="hidden" data-picker-value>
    <div class="cx-picker-list" id="cx-list-{{ $key }}" role="listbox" aria-label="{{ __('Suggestions') }}" data-picker-list hidden></div>
</div>
