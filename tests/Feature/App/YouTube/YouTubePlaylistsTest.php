<?php

declare(strict_types=1);

use App\Actions\SocialAccount\ListYouTubePlaylists;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Social\YouTubePublisher;
use Google\Client;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const YOUTUBE_PLAYLISTS_URL = 'https://youtube.googleapis.com/youtube/v3/playlists*';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['account_id' => $this->user->account_id, 'user_id' => $this->user->id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('admin'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
    $this->channel = SocialAccount::factory()->youtube()->create([
        'workspace_id' => $this->workspace->id,
        'token_expires_at' => now()->addDay(),
    ]);
});

/** The Google client is built after `Http::fake()`, so its requests reach the fakes. */
function bindYouTubePlaylistsClient(): void
{
    $client = new Client;
    $client->setHttpClient(Http::buildClient());
    app()->instance(Client::class, $client);
}

/** @param  list<array{0: string, 1: string}>  $playlists */
function youTubePlaylistPage(array $playlists, ?string $next = null): array
{
    return array_filter([
        'items' => array_map(fn (array $playlist): array => ['id' => $playlist[0], 'snippet' => ['title' => $playlist[1]]], $playlists),
        'nextPageToken' => $next,
    ], fn (mixed $value): bool => $value !== null);
}

function playlistListRequests(): int
{
    return Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/youtube/v3/playlists'))->count();
}

describe('reading the playlists', function () {
    test('the channel own playlists are listed with its default playlist, then kept for five minutes', function () {
        $this->channel->update(['meta' => ['youtube_default_playlist_id' => 'PL2']]);
        Http::fake([YOUTUBE_PLAYLISTS_URL => Http::response(youTubePlaylistPage([['PL1', 'Claude tutorials'], ['PL2', 'Shorts']]))]);
        bindYouTubePlaylistsClient();

        $this->actingAs($this->user)
            ->getJson(route('app.youtube.playlists.index', $this->channel))
            ->assertOk()
            ->assertExactJson([
                'playlists' => [['id' => 'PL1', 'title' => 'Claude tutorials'], ['id' => 'PL2', 'title' => 'Shorts']],
                'truncated' => false,
                'default_playlist_id' => 'PL2',
            ]);

        $this->actingAs($this->user)->getJson(route('app.youtube.playlists.index', $this->channel))->assertOk();

        $request = Http::recorded()->first()[0];

        expect(playlistListRequests())->toBe(1)
            ->and($request->url())->toContain('mine=true')
            ->and($request->url())->toContain('part=snippet')
            ->and($request->url())->toContain('maxResults=50');
    });

    test('the publisher follows the pages and stops after 200 playlists', function () {
        Http::fake([YOUTUBE_PLAYLISTS_URL => Http::sequence()
            ->push(youTubePlaylistPage([['PL1', 'One']], 'p2'))
            ->push(youTubePlaylistPage([['PL2', 'Two']], 'p3'))
            ->push(youTubePlaylistPage([['PL3', 'Three']], 'p4'))
            ->push(youTubePlaylistPage([['PL4', 'Four']], 'p5'))
            ->push(youTubePlaylistPage([['PL5', 'Five']])),
        ]);
        bindYouTubePlaylistsClient();

        $result = app(YouTubePublisher::class)->playlists($this->channel);

        expect(array_column($result['playlists'], 'id'))->toBe(['PL1', 'PL2', 'PL3', 'PL4'])
            ->and($result['truncated'])->toBeTrue()
            ->and(playlistListRequests())->toBe(4)
            ->and(Http::recorded()->last()[0]->url())->toContain('pageToken=p4');
    });

    test('a channel YouTube refuses to list answers with a message, not an error page', function () {
        Http::fake([YOUTUBE_PLAYLISTS_URL => Http::response(['error' => ['code' => 403, 'message' => 'forbidden', 'errors' => [['reason' => 'forbidden']]]], 403)]);
        bindYouTubePlaylistsClient();

        $this->actingAs($this->user)
            ->getJson(route('app.youtube.playlists.index', $this->channel))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['playlists' => __('channels.settings_page.youtube_playlists_failed')]);
    });

    test('only a youtube channel of the current workspace lists playlists', function () {
        Http::fake();
        $linkedin = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);
        $foreign = SocialAccount::factory()->youtube()->create();

        $this->actingAs($this->user)->getJson(route('app.youtube.playlists.index', $linkedin))->assertNotFound();
        $this->actingAs($this->user)->getJson(route('app.youtube.playlists.index', $foreign))->assertNotFound();

        expect(playlistListRequests())->toBe(0);
    });

    test('someone outside the workspace cannot list its playlists', function () {
        Http::fake();

        $this->actingAs(workspaceOutsider($this->workspace))
            ->getJson(route('app.youtube.playlists.index', $this->channel))
            ->assertForbidden();
    });

    test('the composer reads a youtube channel playlists and its default playlist', function () {
        $this->channel->update(['meta' => ['youtube_default_playlist_id' => 'PL1']]);
        Http::fake([YOUTUBE_PLAYLISTS_URL => Http::response(youTubePlaylistPage([['PL1', 'Claude tutorials']]))]);
        bindYouTubePlaylistsClient();

        $this->actingAs($this->user)
            ->getJson(route('app.posts.composer.account', $this->channel))
            ->assertOk()
            ->assertExactJson(['youtubePlaylists' => [
                'playlists' => [['id' => 'PL1', 'title' => 'Claude tutorials']],
                'truncated' => false,
                'default_playlist_id' => 'PL1',
            ]]);
    });

    test('the composer still opens when YouTube does not list the playlists', function () {
        Http::fake([YOUTUBE_PLAYLISTS_URL => Http::response(['error' => ['code' => 500, 'message' => 'backend']], 500)]);
        bindYouTubePlaylistsClient();
        ListYouTubePlaylists::forget($this->channel->id);

        $this->actingAs($this->user)
            ->getJson(route('app.posts.composer.account', $this->channel))
            ->assertOk()
            ->assertJsonPath('youtubePlaylists.playlists', [])
            ->assertJsonPath('youtubePlaylists.default_playlist_id', null);
    });
});

describe('the default playlist of a channel', function () {
    test('an admin sets the default playlist, and the settings page shows it', function () {
        $this->actingAs($this->user)
            ->putJson(route('app.channels.youtube-default-playlist.update', $this->channel), ['playlist_id' => 'PLdefault_1'])
            ->assertOk()
            ->assertExactJson(['default_playlist_id' => 'PLdefault_1']);

        expect($this->channel->fresh()->meta)->toMatchArray(['youtube_default_playlist_id' => 'PLdefault_1']);

        $this->actingAs($this->user)
            ->get(route('app.channels.settings', $this->channel))
            ->assertInertia(fn ($page) => $page
                ->component('app/channels/Settings', false)
                ->where('youtubeDefaultPlaylistId', 'PLdefault_1'));
    });

    test('clearing the default playlist keeps the other channel settings', function () {
        $this->channel->update(['meta' => ['youtube_default_playlist_id' => 'PLold', 'channel_id' => 'UC123']]);

        $this->actingAs($this->user)
            ->putJson(route('app.channels.youtube-default-playlist.update', $this->channel), ['playlist_id' => null])
            ->assertOk()
            ->assertExactJson(['default_playlist_id' => null]);

        expect($this->channel->fresh()->meta)->toBe(['channel_id' => 'UC123']);
    });

    test('a playlist id YouTube never makes is refused', function (mixed $playlistId) {
        $this->actingAs($this->user)
            ->putJson(route('app.channels.youtube-default-playlist.update', $this->channel), ['playlist_id' => $playlistId])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('playlist_id');
    })->with([
        'spaces' => 'PL with spaces',
        'a slash' => 'PL/../x',
        'one character' => 'P',
        'too long' => str_repeat('a', 65),
        'a number' => 12345,
        'the no-playlist value of a post' => 'none',
    ]);

    test('a member who does not manage channels cannot change the default playlist', function () {
        $this->actingAs(workspaceMember($this->workspace))
            ->putJson(route('app.channels.youtube-default-playlist.update', $this->channel), ['playlist_id' => 'PLx'])
            ->assertForbidden();

        expect($this->channel->fresh()->meta ?? [])->not->toHaveKey('youtube_default_playlist_id');
    });

    test('only a youtube channel of the current workspace takes a default playlist', function () {
        $linkedin = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);

        $this->actingAs($this->user)
            ->putJson(route('app.channels.youtube-default-playlist.update', $linkedin), ['playlist_id' => 'PLx'])
            ->assertNotFound();
        $this->actingAs($this->user)
            ->putJson(route('app.channels.youtube-default-playlist.update', SocialAccount::factory()->youtube()->create()), ['playlist_id' => 'PLx'])
            ->assertNotFound();
    });

    test('the settings page of a channel that is not on youtube has no default playlist', function () {
        $linkedin = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);

        $this->actingAs($this->user)
            ->get(route('app.channels.settings', $linkedin))
            ->assertInertia(fn ($page) => $page->where('youtubeDefaultPlaylistId', null));
    });
});
