<?php

// Custom lists: owner, title, description, public flag, TMDB movie ids (in order) and collaborators.
// Collaborators must follow the owner or be followed by them (ListCollaborationService); the seeder makes sure they do.

return [
    ['owner' => 'karim', 'title' => 'Hard sci-fi that respects your brain', 'public' => true,
        'description' => 'Films that take science seriously and still make you feel something. Start with 2001 and finish with Interstellar.',
        'movies' => [62, 157336, 335984, 438631, 693134, 78, 1124]],
    ['owner' => 'karim', 'title' => 'Best of Christopher Nolan, ranked', 'public' => true,
        'description' => 'My personal ranking. Fight me in the comments.',
        'movies' => [157336, 27205, 155, 1124, 872585]],
    ['owner' => 'karim', 'title' => 'Space horror for brave nights', 'public' => true,
        'description' => 'When the spaceship is not a safe place.',
        'movies' => [348, 62, 157336, 78, 335984]],
    ['owner' => 'karim', 'title' => 'Rewatch before Dune 3', 'public' => false,
        'description' => 'Homework.',
        'movies' => [438631, 693134]],

    ['owner' => 'lea', 'title' => 'Musicals and movies about music', 'public' => true,
        'description' => 'For my thesis, and for anyone who thinks musicals are cheesy. They are, and that is the point.',
        'movies' => [313369, 244786, 354912, 194, 372058], 'collaborators' => ['rami']],
    ['owner' => 'lea', 'title' => 'Films with unforgettable colours', 'public' => true,
        'description' => 'Colour as storytelling: greens and reds, pastel pinks, neon oranges.',
        'movies' => [194, 120467, 313369, 335984, 129, 354912]],
    ['owner' => 'lea', 'title' => 'Films to make Sami watch', 'public' => true,
        'description' => 'Educating my brother, one masterpiece at a time.',
        'movies' => [313369, 194, 129, 120467, 637], 'collaborators' => ['sami']],

    ['owner' => 'sofia', 'title' => 'Studio Ghibli starter pack', 'public' => true,
        'description' => 'Never seen a Ghibli film? Start here, in this order.',
        'movies' => [129, 4935, 128]],
    ['owner' => 'sofia', 'title' => 'Animation that adults will love', 'public' => true,
        'description' => 'Proof that animation is a medium, not a genre.',
        'movies' => [129, 14160, 150540, 354912, 324857, 372058, 128], 'collaborators' => ['hana']],
    ['owner' => 'sofia', 'title' => 'Pixar tearjerkers', 'public' => true,
        'description' => 'Bring tissues. Lots of them.',
        'movies' => [14160, 150540, 354912, 862, 12]],

    ['owner' => 'omar', 'title' => 'The Mob, ranked', 'public' => true,
        'description' => 'Classic crime families, cops and rats.',
        'movies' => [238, 240, 769, 1422, 106646]],
    ['owner' => 'omar', 'title' => 'Courtroom and justice', 'public' => true,
        'description' => 'Films I recommend to my law clients when they are nervous.',
        'movies' => [389, 278, 424]],

    ['owner' => 'chloe', 'title' => 'Sunday morning comfort films', 'public' => true,
        'description' => 'Croissant in one hand, remote in the other.',
        'movies' => [194, 120467, 13, 637, 14160]],

    ['owner' => 'daniel', 'title' => 'Turn the volume up', 'public' => true,
        'description' => 'Best action films for a big TV and loud speakers.',
        'movies' => [76341, 361743, 280, 98, 284054, 218]],

    ['owner' => 'maya', 'title' => 'Horror 101', 'public' => true,
        'description' => 'If you are new to horror, these are the essentials. Lights off.',
        'movies' => [694, 348, 419430, 493922, 807]],

    ['owner' => 'youssef', 'title' => 'Tarantino, all of it', 'public' => true,
        'description' => 'Every Tarantino film in the catalogue, in release order.',
        'movies' => [680, 16869, 68718, 466272], 'collaborators' => ['clara']],

    ['owner' => 'emma', 'title' => 'Friday film club, autumn term', 'public' => true,
        'description' => 'What my students and I watched this term, with discussion questions in class.',
        'movies' => [13, 278, 389, 530915, 424, 637], 'collaborators' => ['thomas']],
    ['owner' => 'emma', 'title' => 'Maybe for next term', 'public' => false,
        'description' => 'Need to check age ratings first.',
        'movies' => [872585, 244786, 496243]],

    ['owner' => 'nour', 'title' => 'December marathon', 'public' => true,
        'description' => 'Extended editions only. Snacks required.',
        'movies' => [120, 121, 122]],

    ['owner' => 'lucas', 'title' => 'Films with a twist you will not see coming', 'public' => true,
        'description' => 'No spoilers in the comments please.',
        'movies' => [1124, 807, 419430, 496243, 27205, 550]],

    ['owner' => 'thomas', 'title' => 'Before 1980', 'public' => true,
        'description' => 'The films I projected when I started. Give them a chance.',
        'movies' => [389, 429, 62, 238, 240, 11, 348]],

    ['owner' => 'aisha', 'title' => 'Whodunits and detective stories', 'public' => true,
        'description' => 'Pause before the reveal and make your guess.',
        'movies' => [546554, 807, 274, 1124]],

    ['owner' => 'jad', 'title' => 'MCU essentials', 'public' => true,
        'description' => 'If you only have a weekend before the next Avengers.',
        'movies' => [24428, 284054, 299534]],

    ['owner' => 'ines', 'title' => 'Architecture on screen', 'public' => true,
        'description' => 'Buildings, sets and spaces that tell the story.',
        'movies' => [335984, 693134, 438631, 120467, 62]],

    ['owner' => 'nadim', 'title' => 'Shot by Roger Deakins', 'public' => true,
        'description' => 'Light and frames I wish I had taken.',
        'movies' => [335984, 530915]],

    ['owner' => 'yara', 'title' => 'Night-shift recovery', 'public' => false,
        'description' => 'Warm, funny, short. Nothing sad.',
        'movies' => [13, 14160, 862, 12]],

    ['owner' => 'zeina', 'title' => 'Love stories', 'public' => true,
        'description' => 'My favourite romances.',
        'movies' => [597, 313369, 372058]],

    ['owner' => 'priya', 'title' => 'My top 9.0+', 'public' => true,
        'description' => 'Only films that scored above 9.0 in my spreadsheet.',
        'movies' => [496243, 278, 129, 238]],
];
