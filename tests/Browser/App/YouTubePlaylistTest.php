<?php

declare(strict_types=1);

use App\Enums\PostPlatform\ContentType;
use App\Enums\YouTube\PlaylistWarning;
use App\Jobs\Analytics\BootstrapAccountAnalytics;
use App\Jobs\Analytics\CollectAccountDailySnapshot;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Social\YouTubePlaylist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

/**
 * A subscribed admin with one YouTube channel whose playlists are already
 * read (the composer and the settings page keep them for five minutes).
 *
 * @return array{0: User, 1: SocialAccount}
 */
function youTubePlaylistWorkspace(?string $defaultPlaylistId = null): array
{
    Queue::fake([BootstrapAccountAnalytics::class, CollectAccountDailySnapshot::class]);

    $user = User::factory()->create(['timezone' => 'UTC']);
    $workspace = Workspace::factory()->create(['user_id' => $user->id, 'account_id' => $user->account_id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);

    $channel = SocialAccount::factory()->youtube()->create([
        'workspace_id' => $workspace->id,
        'timezone' => 'UTC',
        'meta' => $defaultPlaylistId === null ? [] : [YouTubePlaylist::DEFAULT_KEY => $defaultPlaylistId],
    ]);
    Cache::put("youtube:playlists:{$channel->id}", [
        'playlists' => [['id' => 'PLshorts', 'title' => 'Shorts'], ['id' => 'PLtutorials', 'title' => 'Claude tutorials']],
        'truncated' => false,
    ], now()->addMinutes(5));

    return [$user->fresh(), $channel];
}

function openYouTubeComposer(mixed $page, SocialAccount $channel): void
{
    waitForOpen($page, '@post-composer-dialog');
    waitFor($page, '@composer-add-account');
    $page->click('@composer-add-account')
        ->click("@composer-account-option-{$channel->id}")
        ->fill("@composer-caption-{$channel->id}", 'A short about Claude Code');
    waitFor($page, '@youtube-playlist');
}

test('a new youtube post starts on the channel default playlist and saves the one picked', function () {
    [$user, $channel] = youTubePlaylistWorkspace('PLshorts');
    $this->actingAs($user);

    $page = visit(route('app.posts.create'));
    openYouTubeComposer($page, $channel);

    $page->assertSeeIn('@youtube-playlist', 'Shorts')
        ->click('@youtube-playlist');
    waitFor($page, '@youtube-playlist-PLtutorials');
    $page->assertSeeIn('@youtube-playlist-none', __('posts.form.youtube.playlist_none'))
        ->click('@youtube-playlist-PLtutorials')
        ->assertSeeIn('@youtube-playlist', 'Claude tutorials')
        ->assertNoJavaScriptErrors()
        ->click('@composer-save-draft');
    waitForGone($page, '@post-composer-dialog');

    expect(data_get(Post::where('social_account_id', $channel->id)->sole()->meta, 'playlist_id'))->toBe('PLtutorials');
});

test('picking none keeps a youtube post out of the channel default playlist', function () {
    [$user, $channel] = youTubePlaylistWorkspace('PLshorts');
    $this->actingAs($user);

    $page = visit(route('app.posts.create'));
    openYouTubeComposer($page, $channel);

    $page->click('@youtube-playlist');
    waitFor($page, '@youtube-playlist-none');
    $page->click('@youtube-playlist-none')
        ->assertSeeIn('@youtube-playlist', __('posts.form.youtube.playlist_none'))
        ->click('@composer-save-draft');
    waitForGone($page, '@post-composer-dialog');

    $post = Post::where('social_account_id', $channel->id)->sole();

    expect(data_get($post->meta, 'playlist_id'))->toBe(YouTubePlaylist::NONE)
        ->and(YouTubePlaylist::chosenFor($post))->toBeNull();
});

test('the channel settings set and clear the default playlist of a youtube channel', function () {
    [$user, $channel] = youTubePlaylistWorkspace();
    $this->actingAs($user);

    $page = visit(route('app.channels.settings', $channel));
    waitFor($page, '@channel-youtube-playlist-trigger');
    $page->assertSeeIn('@channel-youtube-playlist', __('channels.settings_page.youtube_playlist_title'))
        ->assertSeeIn('@channel-youtube-playlist-trigger', __('posts.form.youtube.playlist_none'))
        ->click('@channel-youtube-playlist-trigger');
    waitFor($page, '@channel-youtube-playlist-PLtutorials');
    $page->click('@channel-youtube-playlist-PLtutorials')
        ->assertSeeIn('@channel-youtube-playlist-trigger', 'Claude tutorials');

    waitForDatabase($page, fn (): bool => YouTubePlaylist::defaultFor($channel->fresh()) === 'PLtutorials');

    $page->click('@channel-youtube-playlist-trigger');
    waitFor($page, '@channel-youtube-playlist-none');
    $page->click('@channel-youtube-playlist-none')
        ->assertNoJavaScriptErrors();

    waitForDatabase($page, fn (): bool => YouTubePlaylist::defaultFor($channel->fresh()) === null);
});

test('a Short YouTube did not add to its playlist shows a warning on its card, not a failure', function () {
    [$user, $channel] = youTubePlaylistWorkspace();
    $post = Post::factory()->forAccount($channel, ContentType::YouTubeShort)->published()->create([
        'user_id' => $user->id,
        'platform_url' => 'https://www.youtube.com/shorts/abc',
        'published_at' => now()->subHour(),
    ]);
    YouTubePlaylist::recordWarning($post, PlaylistWarning::NotFound);
    $this->actingAs($user);

    $page = visit(route('app.posts.index', ['tab' => 'sent']));
    waitFor($page, "@post-playlist-warning-{$post->id}");

    $page->assertSeeIn("@post-playlist-warning-{$post->id}", __('posts.publish.youtube_playlist_warning.badge'))
        ->click("@post-playlist-warning-{$post->id}");
    waitForOpen($page, "@post-playlist-warning-popover-{$post->id}");

    $page->assertSeeIn("@post-playlist-warning-popover-{$post->id}", __('posts.publish.youtube_playlist_warning.title'))
        ->assertSeeIn("@post-playlist-warning-popover-{$post->id}", __('posts.publish.youtube_playlist_warning.not_found'))
        ->assertNoJavaScriptErrors();
});
