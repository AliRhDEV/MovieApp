{{-- Every flash message and the validation summary, shown in one place by the layouts (S4-18 FR-3). --}}
@php
    $flashMessages = [
        'success' => ['status', 'success', 'favorite_status', 'watchlist_status', 'list_status'],
        'info' => ['assistant_status'],
        'error' => ['error', 'favorite_error', 'watchlist_error', 'list_error', 'discussion_error', 'assistant_error'],
    ];
@endphp

@foreach($flashMessages as $type => $keys)
    @foreach($keys as $key)
        @if(is_string(session($key)) && session($key) !== '')
            <div class="alert alert-{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</div>
        @endif
    @endforeach
@endforeach

@if(isset($errors) && $errors->any())
    <div class="alert alert-error" role="alert">
        <ul>
            @foreach(array_unique($errors->all()) as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
