<?php

return [
    'first_review' => ['name' => 'First review', 'description' => 'Write 1 visible review', 'icon' => 'star', 'trigger' => 'review', 'target' => 1],
    'critic_10' => ['name' => 'Critic', 'description' => 'Write 10 visible reviews', 'icon' => 'star', 'trigger' => 'review', 'target' => 10],
    'watcher_10' => ['name' => 'Movie buff', 'description' => 'Watch 10 movies', 'icon' => 'film', 'trigger' => 'watched', 'target' => 10],
    'watcher_50' => ['name' => 'Cinephile', 'description' => 'Watch 50 movies', 'icon' => 'film', 'trigger' => 'watched', 'target' => 50],
    'curator' => ['name' => 'Curator', 'description' => 'Make 3 public lists with at least 5 movies each', 'icon' => 'list', 'trigger' => 'list', 'target' => 3],
    'popular_5' => ['name' => 'Rising star', 'description' => 'Gain 5 followers', 'icon' => 'users', 'trigger' => 'follower', 'target' => 5],
    'popular_25' => ['name' => 'Influencer', 'description' => 'Gain 25 followers', 'icon' => 'users', 'trigger' => 'follower', 'target' => 25],
    'host' => ['name' => 'Host', 'description' => 'Host a confirmed movie night', 'icon' => 'calendar', 'trigger' => 'night_confirmed', 'target' => 1],
    'talker' => ['name' => 'Talker', 'description' => 'Post 20 discussion messages', 'icon' => 'message', 'trigger' => 'message', 'target' => 20],
    'explorer' => ['name' => 'Explorer', 'description' => 'Watch movies from 8 different genres', 'icon' => 'globe', 'trigger' => 'watched', 'target' => 8],
];
