{{-- "Share" panel (owner only, S3-36 UI-1): current editors + an invite picker like S3-07's. --}}
<details class="panel share-panel">
    <summary class="share-panel-summary">
        <span class="share-panel-icon">@include('partials.icon', ['name' => 'users'])</span>
        <span>{{ __('Share') }}</span>
        @if($collaborators->isNotEmpty())
            <span class="badge">{{ $collaborators->count() }}</span>
        @endif
        <span class="share-panel-chevron">@include('partials.icon', ['name' => 'chevron-down'])</span>
    </summary>

    @if($collaborators->isNotEmpty())
        <h3>{{ __('Editors') }}</h3>
        <ul class="participant-list share-editors">
            @foreach($collaborators as $editor)
                <li style="justify-content:space-between;">
                    <span class="checkbox">
                        @if($editor->avatar_path)
                            <img class="avatar avatar-sm" src="{{ asset('storage/'.$editor->avatar_path) }}" alt="">
                        @else
                            <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($editor->name, 0, 1)) }}</span>
                        @endif
                        {{ $editor->name }}
                    </span>
                    <form method="POST" action="{{ route('lists.collaborators.destroy', [$list, $editor]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm" type="submit">
                            @include('partials.icon', ['name' => 'trash']) {{ __('Remove') }}
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <h3>{{ __('Add an editor') }}</h3>
    <form class="inline-search" method="GET" action="{{ route('lists.show', $list) }}">
        <label for="collab-q">{{ __('Search people you follow or who follow you') }}</label>
        <div class="actions">
            <input id="collab-q" type="search" name="collab_q" maxlength="50" value="{{ $collabSearch }}">
            <button class="btn btn-secondary" type="submit">{{ __('Search') }}</button>
        </div>
    </form>
    @error('collab_q') <div class="field-error">{{ $message }}</div> @enderror
    <form method="POST" action="{{ route('lists.collaborators.store', $list) }}">
        @csrf
        @error('user_ids') <div class="field-error" role="alert">{{ $message }}</div> @enderror
        @if($eligibleEditors->isEmpty())
            <p class="meta">{{ __('No eligible people found.') }}</p>
        @else
            <ul class="participant-list person-picks">
                @foreach($eligibleEditors as $person)
                    <li>
                        <label class="checkbox person-pick">
                            <input type="checkbox" name="user_ids[]" value="{{ $person->id }}" @checked(in_array($person->id, old('user_ids', [])))>
                            @if($person->avatar_path)
                                <img class="avatar avatar-sm" src="{{ asset('storage/'.$person->avatar_path) }}" alt="">
                            @else
                                <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                            @endif
                            {{ $person->name }}
                        </label>
                    </li>
                @endforeach
            </ul>
            <button class="btn btn-primary" type="submit">{{ __('Add selected') }}</button>
        @endif
    </form>
</details>
