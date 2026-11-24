@php
    $groups = [
        'accepted' => ['label' => 'Going', 'badge' => 'badge-success'],
        'maybe' => ['label' => 'Maybe', 'badge' => 'badge-accent'],
        'pending' => ['label' => 'Invited, no answer', 'badge' => 'badge-private'],
        'declined' => ['label' => "Can't go", 'badge' => 'badge-danger'],
    ];
    $canRemove = auth()->id() === $night->host_user_id
        && in_array($night->status, \App\Support\MovieNightStatus::EDITABLE, true)
        && ! $night->hasStarted();
@endphp

@foreach($groups as $response => $group)
    @php $members = $night->participants->where('response', $response)->sortBy(fn ($member) => $member->user?->name); @endphp
    <section class="panel" aria-label="{{ $group['label'] }}">
        <h3><span class="badge {{ $group['badge'] }}">{{ $group['label'] }} ({{ $members->count() }})</span></h3>
        @if($members->isEmpty())
            <p class="meta">No members yet.</p>
        @else
            <ul class="participant-list">
                @foreach($members as $participant)
                    <li>
                        @if($participant->user?->avatar_path)
                            <img class="avatar avatar-sm" src="{{ asset('storage/'.$participant->user->avatar_path) }}" alt="">
                        @else
                            <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($participant->user?->name ?? '?', 0, 1)) }}</span>
                        @endif
                        @if($participant->user)
                            <a href="{{ route('users.show', $participant->user) }}">{{ $participant->user->name }}</a>
                        @else
                            <span>Former member</span>
                        @endif
                        @if($participant->user_id === $night->host_user_id)
                            <span class="badge badge-accent">Host</span>
                        @elseif($canRemove)
                            <form method="POST" action="{{ route('movie-nights.invitations.destroy', [$night, $participant]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-secondary btn-sm" type="submit" aria-label="Remove {{ $participant->user?->name ?? 'member' }}">Remove</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endforeach
