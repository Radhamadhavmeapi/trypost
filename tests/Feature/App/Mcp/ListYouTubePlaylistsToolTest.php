<?php

declare(strict_types=1);

use App\Mcp\Servers\TryPostServer;
use App\Mcp\Tools\SocialAccount\ListYouTubePlaylistsTool;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Google\Client;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\Fluent\AssertableJson;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('member'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

/** The Google client is built after `Http::fake()`, so its requests reach the fakes. */
function bindMcpYouTubePlaylistsClient(): void
{
    $client = new Client;
    $client->setHttpClient(Http::buildClient());
    app()->instance(Client::class, $client);
}

test('lists the youtube channel own playlists with its default playlist', function () {
    $account = SocialAccount::factory()->youtube()->create([
        'workspace_id' => $this->workspace->id,
        'token_expires_at' => now()->addDay(),
        'meta' => ['youtube_default_playlist_id' => 'PL2'],
    ]);
    Http::fake(['https://youtube.googleapis.com/youtube/v3/playlists*' => Http::response(['items' => [
        ['id' => 'PL1', 'snippet' => ['title' => 'Claude tutorials']],
        ['id' => 'PL2', 'snippet' => ['title' => 'Shorts']],
    ]])]);
    bindMcpYouTubePlaylistsClient();

    TryPostServer::actingAs($this->user)
        ->tool(ListYouTubePlaylistsTool::class, ['account_id' => $account->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('playlists', [['id' => 'PL1', 'title' => 'Claude tutorials'], ['id' => 'PL2', 'title' => 'Shorts']])
            ->where('truncated', false)
            ->where('default_playlist_id', 'PL2'));

    expect(Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'mine=true'))->count())->toBe(1);
});

test('refuses a channel that is not on youtube', function () {
    $account = SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->workspace->id]);
    Http::fake();

    TryPostServer::actingAs($this->user)
        ->tool(ListYouTubePlaylistsTool::class, ['account_id' => $account->id])
        ->assertHasErrors(['This tool only works with YouTube social accounts.']);

    Http::assertNothingSent();
});

test('answers not found for a youtube channel of another workspace', function () {
    $foreign = SocialAccount::factory()->youtube()->create();
    Http::fake();

    TryPostServer::actingAs($this->user)
        ->tool(ListYouTubePlaylistsTool::class, ['account_id' => $foreign->id])
        ->assertHasErrors(['Social account not found.']);
});

test('a refusal from YouTube is a readable error', function () {
    $account = SocialAccount::factory()->youtube()->create(['workspace_id' => $this->workspace->id, 'token_expires_at' => now()->addDay()]);
    Http::fake(['https://youtube.googleapis.com/youtube/v3/playlists*' => Http::response(['error' => ['code' => 403, 'message' => 'forbidden']], 403)]);
    bindMcpYouTubePlaylistsClient();

    TryPostServer::actingAs($this->user)
        ->tool(ListYouTubePlaylistsTool::class, ['account_id' => $account->id])
        ->assertHasErrors(['YouTube did not return the playlists of this channel. Try again later.']);
});
