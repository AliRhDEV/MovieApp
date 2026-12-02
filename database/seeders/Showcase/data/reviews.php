<?php

// Written reviews: [member key, TMDB movie id, rating 1-5, text, contains spoilers].
// The seeder adds the movie to the member's watch history when it is not there yet.

return [
    // Karim: sci-fi
    ['karim', 157336, 5, 'The docking scene still makes my hands sweat. Zimmer\'s organ score does half the storytelling and the other half is McConaughey crying at the video messages. A film about love that pretends to be about physics.', false],
    ['karim', 335984, 5, 'Every frame could hang in a gallery. Slow, yes, but it earns every minute. A rare sequel that deepens the original instead of repeating it.', false],
    ['karim', 693134, 5, 'Bigger, darker and somehow more intimate than part one. The black-and-white arena sequence is one of the best things I have seen in a cinema.', false],
    ['karim', 438631, 4, 'Gorgeous world-building and a sound design that shakes your seat. It ends just as it gets going, which is my only complaint.', false],
    ['karim', 603, 5, 'Still the blueprint for modern action. Bullet time looked like magic in 1999 and the ideas underneath are even better than the effects.', false],
    ['karim', 62, 4, 'Not an easy watch and the pacing will test you, but the match cut from the bone to the satellite is cinema history.', false],
    ['karim', 348, 5, 'A haunted house in space. Almost nothing happens for forty minutes and that is exactly why it works.', false],
    ['karim', 27205, 5, 'I have watched it six times and I still argue with my friends about the spinning top. The hallway fight is incredible practical work.', true],
    ['karim', 78, 4, 'The atmosphere is untouchable. The tears in rain monologue alone is worth the watch.', false],
    ['karim', 545611, 4, 'Chaotic, silly, then suddenly devastating. I did not expect the googly eye scene to hit that hard.', false],
    ['karim', 11, 4, 'Pure adventure. Simple story, perfectly told. The trench run still works.', false],
    ['karim', 280, 5, 'The best action sequel ever made. The liquid metal effects still look better than most of today\'s CGI.', false],

    // Léa: musicals and romance
    ['lea', 313369, 5, 'The epilogue destroyed me. Seven minutes of "what if" without a single word of dialogue. The colours, the long takes, the planetarium dance... I could write a whole thesis on this film. Actually I am.', true],
    ['lea', 244786, 5, 'Is greatness worth this much pain? The final drum solo is the most stressful ten minutes I have ever enjoyed.', false],
    ['lea', 194, 5, 'Un film qui donne envie de remarquer les petites choses. Les couleurs vertes et rouges, la musique de Yann Tiersen, Audrey Tautou parfaite. Magnifique.', false],
    ['lea', 597, 4, 'Too long, too much, and I still cry every single time. Kate Winslet carries the whole film.', false],
    ['lea', 372058, 5, 'A love story told through time and a comet. The soundtrack by Radwimps lives in my head now.', false],
    ['lea', 120467, 4, 'Every shot looks like a pastry box. Funny, sad and very precise. Ralph Fiennes is hilarious.', false],
    ['lea', 13, 4, 'Sentimental, but it knows exactly what it is doing. Tom Hanks makes it impossible not to care.', false],

    // Sofia: animation
    ['sofia', 129, 5, 'Every time I rewatch it I notice a new background detail. No villain in the usual sense, just a girl growing up. Miyazaki at his best.', false],
    ['sofia', 4935, 5, 'The castle design alone is a masterpiece of animation. A messy plot, but who cares when it looks and feels like this.', false],
    ['sofia', 128, 5, 'Animation can be epic, violent and complex. Nature is neither good nor evil here, and that is rare in any film.', false],
    ['sofia', 14160, 5, 'The first ten minutes are a complete short film about a whole life. I was a mess before the house even took off.', false],
    ['sofia', 150540, 4, 'A clever way to explain emotions to kids and adults at the same time. Bing Bong, why did you do that to me.', true],
    ['sofia', 354912, 5, 'The colours of the Land of the Dead are unreal. Remember Me at the end got the whole cinema crying.', false],
    ['sofia', 324857, 5, 'It looks like a comic book came alive. Every character has a different animation style and it still feels coherent. Revolutionary.', false],
    ['sofia', 862, 4, 'Still holds up after all these years. The friendship between Woody and Buzz is the heart of it.', false],

    // Omar: crime classics
    ['omar', 238, 5, 'Perfect from the first line to the closing door. Brando gets the fame, but Pacino\'s slow transformation is the real film.', false],
    ['omar', 240, 5, 'Even better than the first, and I do not say that lightly. The parallel structure with young Vito is beautifully done.', false],
    ['omar', 389, 5, 'One room, twelve men, zero special effects, and more tension than most thrillers. Every law student should watch it.', false],
    ['omar', 769, 4, 'Energetic, funny, terrifying. The Copacabana long take is pure showing off and I love it.', false],
    ['omar', 1422, 4, 'Great cast and a twisty ending. A bit long in the middle, but Nicholson is having the time of his life.', false],
    ['omar', 278, 5, 'Hope is a dangerous thing, and this film makes you believe in it anyway. Morgan Freeman\'s narration is perfect.', false],
    ['omar', 106646, 3, 'Very entertaining but exhausting. Three hours of excess is a lot even when DiCaprio is this good.', false],

    // Chloé: French comfort films
    ['chloe', 194, 5, 'Mon film doudou. Je le regarde chaque hiver avec un chocolat chaud. Paris n\'a jamais été aussi joli.', false],
    ['chloe', 120467, 5, 'Wes Anderson at his most charming. The symmetry, the pink boxes, the tiny jokes in the background. Pure joy.', false],
    ['chloe', 313369, 4, 'Beautiful, but that ending hurt. I wanted them to choose each other.', false],
    ['chloe', 637, 5, 'Funny for an hour and then heartbreaking. Benigni manages both tones without ever feeling fake.', false],
    ['chloe', 13, 3, 'Lovely moments, but it feels long and a bit too sweet for me.', false],

    // Daniel: blockbusters
    ['daniel', 76341, 5, 'Two hours of chase and it never gets boring. Practical stunts, real cars, real explosions. Furiosa is the real hero.', false],
    ['daniel', 361743, 5, 'Saw it three times in cinema. The flying scenes are real and you can feel it. Best blockbuster in years.', false],
    ['daniel', 284054, 5, 'Wakanda looks amazing and Killmonger is the best Marvel villain because he is partly right. Rest in peace, Chadwick.', false],
    ['daniel', 299534, 4, 'Too long and the time travel rules make no sense, but the portals scene made the whole cinema scream.', true],
    ['daniel', 98, 5, 'Are you not entertained? I was. Russell Crowe at his best and a great score.', false],
    ['daniel', 218, 4, 'Low budget, big ideas. Schwarzenegger barely speaks and is terrifying.', false],
    ['daniel', 24428, 4, 'The first time all the heroes are together. The circle shot in New York is a classic.', false],

    // Maya: horror
    ['maya', 493922, 5, 'The most upsetting film I have seen in years. Toni Collette deserved every award. That dinner scene. That sound.', true],
    ['maya', 419430, 5, 'Smart, scary and funny at the same time. It works on a second watch even better because every line has two meanings.', false],
    ['maya', 694, 5, 'Kubrick builds dread with hallways and carpets. Shelley Duvall\'s performance deserves more credit.', false],
    ['maya', 348, 5, 'The chestburster scene is still shocking. Ripley is the original final girl.', false],
    ['maya', 807, 4, 'Grim, rainy and relentless. What\'s in the box is one of the darkest endings in mainstream cinema.', true],
    ['maya', 274, 5, 'Hopkins is on screen for sixteen minutes and owns the whole film. Clarice deserves more love.', false],

    // Youssef: Tarantino and Scorsese
    ['youssef', 680, 5, 'Le dialogue sur le Royale with Cheese, la danse de Mia et Vincent, le montage dans le désordre... Culte.', false],
    ['youssef', 16869, 5, 'The opening scene in the farmhouse is twenty minutes of pure tension. Christoph Waltz is unforgettable.', false],
    ['youssef', 68718, 4, 'Brutal and funny. The dinner scene with DiCaprio is a masterclass, even with the bleeding hand.', false],
    ['youssef', 466272, 4, 'A love letter to old Hollywood. Slow, but the last twenty minutes are wild.', true],
    ['youssef', 769, 5, 'Scorsese at full speed. The narration, the music, the freeze frames. Everything a gangster film should be.', false],
    ['youssef', 106646, 4, 'Absurd and hilarious. The quaalude scene is the funniest physical comedy DiCaprio has done.', false],
    ['youssef', 429, 5, 'The final three-way stand-off with Morricone\'s music is perfection. Westerns do not get better than this.', false],

    // Emma: history and drama
    ['emma', 424, 5, 'Hard to watch and important to watch. The girl in the red coat stays with you forever.', false],
    ['emma', 530915, 5, 'The one-shot style puts you right in the trench with them. My students were silent for five minutes after the credits.', false],
    ['emma', 872585, 4, 'Dense, loud and fascinating. The Trinity test sequence is incredible. You need to pay attention to the timeline.', false],
    ['emma', 13, 5, 'We watched this in film club and my students loved it. A perfect film to talk about history.', false],
    ['emma', 278, 5, 'The best film about friendship and patience. I show it to every class.', false],
    ['emma', 389, 5, 'A masterclass in persuasion and prejudice. Perfect for a classroom debate afterwards.', false],

    // Rami: music
    ['rami', 244786, 5, 'As a drummer, I can tell you: the editing matches the rhythm perfectly. Fletcher is a monster, and I have met smaller versions of him.', false],
    ['rami', 313369, 4, 'The music is lovely, the jazz debates are a bit simplified, but City of Stars is still on my piano.', false],
    ['rami', 354912, 5, 'The music is the story. Remember Me appears three times with three different meanings. Clever writing.', false],
    ['rami', 157336, 5, 'That organ score! I listened to the soundtrack for weeks after.', false],

    // Nour: fantasy
    ['nour', 120, 5, 'The film that started it all for me. The Shire, Rivendell, the Mines of Moria. Perfect casting everywhere.', false],
    ['nour', 121, 5, 'Helm\'s Deep is one of the greatest battle scenes ever filmed. Gollum talking to himself is genius.', false],
    ['nour', 122, 5, 'I cry at "My friends, you bow to no one" every single December. The best ending to any trilogy.', true],
    ['nour', 4935, 4, 'Magical. The plot gets lost at the end, but Calcifer is the best fire demon in cinema.', false],

    // Lucas: Nolan
    ['lucas', 1124, 5, 'Are you watching closely? A film built like a magic trick. The second viewing is a completely different film.', false],
    ['lucas', 27205, 5, 'Quatre niveaux de rêve, quatre vitesses de temps, et on suit toujours. Un vrai casse-tête bien construit.', false],
    ['lucas', 157336, 4, 'The science is mostly solid and the black hole is beautiful. The love-as-a-dimension part lost me a bit.', false],
    ['lucas', 155, 5, 'The Joker\'s interrogation scene is perfect. Heath Ledger made everyone else\'s villain look small.', false],
    ['lucas', 872585, 5, 'Three hours of people talking in rooms and I was on the edge of my seat. Cillian Murphy is haunting.', false],

    // Hana: anime
    ['hana', 372058, 5, 'I saw it on a plane between Osaka and London and cried in front of strangers. The body swap comedy turns into something much bigger.', false],
    ['hana', 129, 5, 'My grandmother took me to see this in 2001. It feels like home every time.', false],
    ['hana', 128, 4, 'More serious than other Ghibli films. San and Ashitaka are great characters.', false],

    // Mateo: westerns and war
    ['mateo', 429, 5, 'Leone made a three-hour western feel like an opera. Eli Wallach steals every scene as Tuco.', false],
    ['mateo', 530915, 5, 'Technically brilliant. The night scene in the burning town looks like a painting from hell.', false],
    ['mateo', 68718, 4, 'A spaghetti western in spirit. Too long at the end, but great fun.', false],

    // Yara: feel-good
    ['yara', 13, 5, 'My favourite comfort movie. Life is like a box of chocolates and this film is the good one.', false],
    ['yara', 14160, 5, 'Cried in the first ten minutes, laughed for the rest. Dug the dog is my spirit animal.', false],
    ['yara', 862, 4, 'Watched it with my nephews and enjoyed it more than they did.', false],
    ['yara', 493922, 1, 'My friends tricked me into watching this. I did not sleep for two days. Never again.', false],

    // Thomas: classics
    ['thomas', 62, 5, 'I projected this film in 70mm in 1978 and the audience was silent for the whole Stargate sequence. It was made for the big screen.', false],
    ['thomas', 389, 5, 'Lumet makes the room smaller with every scene by changing the lenses. A lesson in direction.', false],
    ['thomas', 694, 4, 'Kubrick\'s steadicam work in the hotel corridors changed how films were shot.', false],
    ['thomas', 11, 5, 'I remember the queue around the block in 1977. Nothing looked like this before.', false],
    ['thomas', 238, 5, 'The lighting by Gordon Willis is so dark that projectionists complained. It was right.', false],
    ['thomas', 299534, 2, 'Too long, too loud, and I did not know half the characters. Not my kind of cinema, I am afraid.', false],

    // Aisha: mystery
    ['aisha', 546554, 5, 'A perfect modern whodunit. Daniel Craig\'s accent is ridiculous and I loved every second.', false],
    ['aisha', 807, 5, 'Fincher\'s best. Grim and smart, with an ending you cannot forget.', false],
    ['aisha', 274, 5, 'Still the best serial killer thriller. The night vision sequence is terrifying.', false],
    ['aisha', 1124, 4, 'I suspected the twist, but the way it was told was still great.', false],
    ['aisha', 496243, 5, 'Starts as a comedy, turns into a thriller, ends as a tragedy. The stairs say everything about class.', false],

    // Jad: Marvel
    ['jad', 299534, 5, 'I waited eleven years for "Avengers assemble" and it was worth it. I cried twice.', true],
    ['jad', 24428, 5, 'The movie that made me a Marvel fan. Hulk vs Loki is still the funniest moment in the MCU.', false],
    ['jad', 284054, 5, 'Best soundtrack in the MCU, best villain, best world. Wakanda forever.', false],
    ['jad', 324857, 5, 'The best Spider-Man film, and it is animated. The leap of faith scene gave me chills.', false],

    // Inès: Villeneuve
    ['ines', 693134, 5, 'Les décors, la lumière, la musique, tout est immense. Villeneuve filme le désert comme un architecte.', false],
    ['ines', 335984, 5, 'The orange Las Vegas scenes are breathtaking. Roger Deakins deserved that Oscar.', false],
    ['ines', 438631, 5, 'Huge brutalist spaceships and quiet characters. This is how sci-fi should feel.', false],

    // Priya: ratings to one decimal
    ['priya', 496243, 5, 'My spreadsheet says 9.4. Rewatch value is very high. The tonal shifts are perfect.', false],
    ['priya', 120467, 4, 'Spreadsheet score 8.6. Visually perfect, emotionally a little distant.', false],
    ['priya', 546554, 4, 'Spreadsheet score 8.3. Fun mystery, great cast, slightly predictable ending.', false],

    // Sami
    ['sami', 280, 5, 'Hasta la vista, baby. Best movie ever. Léa disagrees, she is wrong.', false],
    ['sami', 313369, 2, 'My sister made me watch this. The songs are fine but nobody explodes.', false],

    // Clara
    ['clara', 637, 5, 'La vita è bella. My nonna and I watch it every year and we cry at the same moment every time.', false],
    ['clara', 429, 5, 'Morricone\'s theme is the sound of my childhood summers.', false],

    // Nadim: cinematography
    ['nadim', 335984, 5, 'Every frame is a photograph. I took more than a hundred screenshots on my second watch.', false],
    ['nadim', 530915, 5, 'Deakins\' flare lighting in the night scene is unreal. Pure visual storytelling.', false],

    // Julia
    ['julia', 637, 5, 'Watched with Czech subtitles, then Italian. Funny and devastating in both.', false],
    ['julia', 372058, 4, 'Beautiful and very romantic, with a clever twist in the middle.', false],

    // Rita (admin)
    ['rita', 807, 5, 'Still the darkest ending I know. Please tag your spoilers in the discussions about this one!', false],
    ['rita', 546554, 4, 'A good recommendation for a group movie night. Everyone has a theory by the end.', false],

    // Victor (blocked): spam, hidden by moderation
    ['victor', 299534, 5, 'Watch all new movies FREE in HD at my site, link in bio!!! Best streaming deals', false],
];
