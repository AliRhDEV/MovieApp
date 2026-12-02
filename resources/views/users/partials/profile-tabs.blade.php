{{--
    Underline tabs shared by a member's profile, badges and connections pages.
    $profileUser, $current ('profile' | 'badges' | 'followers' | 'following'), optional $navLabel.
    The Badges tab follows UserBadgesController's rule, so it never links to a page that would answer 403.
--}}
@php
    $tabViewer = auth()->user();
    $tabShowsBadges = $tabViewer && ($tabViewer->is($profileUser) || $tabViewer->isAdmin()
        || ($profileUser->is_profile_public && $profileUser->show_activity));
@endphp
<nav class="tabs profile-tabs" aria-label="{{ $navLabel ?? __('Profile connections') }}">
    <a href="{{ route('users.show', ['user' => $profileUser->id]) }}" @if($current === 'profile') aria-current="page" @endif>{{ __('Overview') }}</a>
    @if($tabShowsBadges)
        <a href="{{ route('users.badges', ['user' => $profileUser->id]) }}" @if($current === 'badges') aria-current="page" @endif>{{ __('Badges') }}</a>
    @endif
    <a href="{{ route('users.followers', ['user' => $profileUser->id]) }}"
       @if($current === 'followers') aria-current="page" @endif>{{ __('Followers') }}</a>
    <a href="{{ route('users.following', ['user' => $profileUser->id]) }}"
       @if($current === 'following') aria-current="page" @endif>{{ __('Following') }}</a>
</nav>
