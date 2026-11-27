<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieList;
use App\Models\User;
use App\Notifications\ListCollaborationInvited;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CollaborativeListTest extends TestCase
{
    use RefreshDatabase;

    private function listFor(User $owner, bool $public = false, string $title = 'Trip movies'): MovieList
    {
        return MovieList::factory()->for($owner, 'user')->create(['title' => $title, 'is_public' => $public]);
    }

    // ---------- AC-1 ----------

    public function test_owner_adds_an_editor_who_is_notified_and_sees_the_list_under_shared_with_me(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $owner->following()->attach($editor);
        $list = $this->listFor($owner, title: 'Trip movies');

        $this->actingAs($owner)->post(route('lists.collaborators.store', $list), [
            'user_ids' => [$editor->id],
        ])->assertRedirect(route('lists.show', $list));

        $this->assertTrue($list->collaborators()->whereKey($editor->id)->exists());
        Notification::assertSentTo($editor, ListCollaborationInvited::class);

        $this->actingAs($editor)->get(route('lists.index'))
            ->assertOk()
            ->assertSee('Trip movies');
    }

    public function test_only_people_the_owner_follows_or_is_followed_by_can_be_added(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $list = $this->listFor($owner);

        $this->actingAs($owner)->post(route('lists.collaborators.store', $list), [
            'user_ids' => [$stranger->id],
        ])->assertSessionHasErrors('user_ids');

        $this->assertFalse($list->collaborators()->whereKey($stranger->id)->exists());
    }

    public function test_someone_other_than_the_owner_cannot_add_editors(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $candidate = User::factory()->create();
        $owner->following()->attach($candidate);
        $list = $this->listFor($owner);

        $this->actingAs($intruder)->post(route('lists.collaborators.store', $list), [
            'user_ids' => [$candidate->id],
        ])->assertForbidden();
    }

    // ---------- AC-2 ----------

    public function test_editor_adds_and_removes_a_movie_and_is_credited(): void
    {
        $owner = User::factory()->create(['name' => 'Demo User 01']);
        $editor = User::factory()->create(['name' => 'Demo User 02']);
        $owner->following()->attach($editor);
        $list = $this->listFor($owner);
        $list->collaborators()->attach($editor);
        $movie = Movie::factory()->create(['title' => 'Interstellar']);

        $this->actingAs($editor)->post(route('lists.movies.store'), [
            'list_id' => $list->id,
            'tmdb_id' => $movie->tmdb_id,
        ])->assertSessionHas('list_status', 'Added "Interstellar" to "Trip movies".');

        $this->assertTrue($list->movies()->whereKey($movie->id)->exists());
        $this->assertSame($editor->id, $list->items()->first()->added_by);

        $this->actingAs($owner)->get(route('lists.show', $list))
            ->assertOk()
            ->assertSee('Added by Demo User 02');

        $this->actingAs($editor)->delete(route('lists.movies.destroy', [$list, $movie]))
            ->assertRedirect(route('lists.show', $list));

        $this->assertFalse($list->movies()->whereKey($movie->id)->exists());
    }

    public function test_a_former_members_additions_are_attributed_once_their_account_is_deleted(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $owner->following()->attach($editor);
        $list = $this->listFor($owner, public: true);
        $list->collaborators()->attach($editor);
        $movie = Movie::factory()->create(['title' => 'Gladiator']);
        $list->movies()->attach($movie, ['added_by' => $editor->id]);

        $editor->delete();

        $this->actingAs($owner)->get(route('lists.show', $list))
            ->assertOk()
            ->assertSee('Added by a former member');
    }

    // ---------- AC-3 ----------

    public function test_an_editor_cannot_rename_delete_or_manage_editors(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $another = User::factory()->create();
        $owner->following()->attach($editor);
        $owner->following()->attach($another);
        $list = $this->listFor($owner);
        $list->collaborators()->attach($editor);

        $this->actingAs($editor)->put(route('lists.update', $list), ['title' => 'Hacked'])
            ->assertForbidden();
        $this->actingAs($editor)->delete(route('lists.destroy', $list))
            ->assertForbidden();
        $this->actingAs($editor)->post(route('lists.collaborators.store', $list), ['user_ids' => [$another->id]])
            ->assertForbidden();

        $this->assertSame('Trip movies', $list->refresh()->title);
        $this->assertModelExists($list);
    }

    // ---------- AC-4 ----------

    public function test_a_stranger_gets_403_on_a_private_shared_list(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $owner->following()->attach($editor);
        $list = $this->listFor($owner, public: false);
        $list->collaborators()->attach($editor);

        $this->actingAs(User::factory()->create())
            ->get(route('lists.show', $list))
            ->assertForbidden();
    }

    // ---------- AC-5 ----------

    public function test_an_eleventh_editor_is_refused(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner);
        $editors = User::factory()->count(10)->create();

        foreach ($editors as $editor) {
            $owner->following()->attach($editor);
        }
        $list->collaborators()->attach($editors->pluck('id'));

        $eleventh = User::factory()->create();
        $owner->following()->attach($eleventh);

        $this->actingAs($owner)->post(route('lists.collaborators.store', $list), [
            'user_ids' => [$eleventh->id],
        ])->assertSessionHasErrors('user_ids');

        $this->assertSame(10, $list->collaborators()->count());
    }

    // ---------- AC-6 ----------

    public function test_an_editor_can_leave_and_loses_access(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $owner->following()->attach($editor);
        $list = $this->listFor($owner, public: false);
        $list->collaborators()->attach($editor);

        $this->actingAs($editor)->delete(route('lists.leave', $list))
            ->assertRedirect(route('lists.index'));

        $this->assertFalse($list->collaborators()->whereKey($editor->id)->exists());
        $this->actingAs($editor)->get(route('lists.show', $list))->assertForbidden();
    }

    public function test_someone_who_is_not_an_editor_cannot_leave(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner, public: true);

        $this->actingAs(User::factory()->create())
            ->delete(route('lists.leave', $list))
            ->assertForbidden();
    }

    // ---------- FR-2: owner removes an editor ----------

    public function test_owner_removes_an_editor(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $owner->following()->attach($editor);
        $list = $this->listFor($owner);
        $list->collaborators()->attach($editor);

        $this->actingAs($owner)->delete(route('lists.collaborators.destroy', [$list, $editor]))
            ->assertRedirect(route('lists.show', $list));

        $this->assertFalse($list->collaborators()->whereKey($editor->id)->exists());
    }

    // ---------- BR-1 ----------

    public function test_the_owner_is_never_their_own_collaborator(): void
    {
        $owner = User::factory()->create();
        $list = $this->listFor($owner);

        $this->actingAs($owner)->post(route('lists.collaborators.store', $list), [
            'user_ids' => [$owner->id],
        ])->assertSessionHasErrors('user_ids');

        $this->assertFalse($list->collaborators()->whereKey($owner->id)->exists());
    }

    // ---------- Speed ----------

    public function test_the_list_page_looks_up_the_editor_once_however_many_movies_it_shows(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $list = $this->listFor($owner);
        $list->collaborators()->attach($editor);

        foreach (Movie::factory()->count(4)->create() as $movie) {
            $list->movies()->attach($movie, ['added_by' => $owner->id]);
        }

        DB::enableQueryLog();

        $this->actingAs($editor)->get(route('lists.show', $list))->assertOk();

        // Every movie row has a "Remove" button that depends on the same answer.
        $editorChecks = collect(DB::getQueryLog())->filter(
            fn (array $query) => str_contains($query['query'], 'exists')
                && str_contains($query['query'], 'movie_list_collaborators')
        );

        $this->assertCount(1, $editorChecks);
    }
}
