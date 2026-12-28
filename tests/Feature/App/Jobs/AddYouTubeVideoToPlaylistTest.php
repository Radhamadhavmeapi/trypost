<?php

declare(strict_types=1);

use App\Enums\Post\PublishStatus;
use App\Enums\PostPlatform\ContentType;
use App\Enums\SocialAccount\Status as AccountStatus;
use App\Enums\YouTube\PlaylistWarning;
use App\Http\Resources\App\PostCardResource;
use App\Jobs\AddYouTubeVideoToPlaylist;
use App\Jobs\PublishToSocialPlatform;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Support\Social\YouTubePlaylist;
use Google\Client;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const YOUTUBE_PLAYLIST_ITEMS_URL = 'https://youtube.googleapis.com/youtube/v3/playlistItems*';

beforeEach(function () {
    Queue::fake();

    $this->account = SocialAccount::factory()->youtube()->create([
        'token_expires_at' => now()->addDay(),
        'meta' => ['youtube_default_playlist_id' => 'PLdefault'],
    ]);
    $this->post = Post::factory()->forAccount($this->account, ContentType::YouTubeShort)->published()->create([
        'platform_post_id' => 'short-id',
        'meta' => ['title' => 'A short', 'playlist_id' => 'PLpicked'],
    ]);
});

/**
 * The Google client is built after `Http::fake()`, so its requests reach the fakes.
 */
function runAddYouTubeVideoToPlaylist(Post $post, int $attempt = 1): AddYouTubeVideoToPlaylist
{
    $client = new Client;
    $client->setHttpClient(Http::buildClient());
    app()->instance(Client::class, $client);

    $job = (new AddYouTubeVideoToPlaylist($post))->withFakeQueueInteractions();
    $job->job->attempts = $attempt;
    app()->call([$job, 'handle']);

    return $job;
}

/** @return list<Request> */
function playlistInserts(): array
{
    return Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/youtube/v3/playlistItems'))
        ->map(fn (array $pair): Request => $pair[0])
        ->values()
        ->all();
}

function youTubeRefusal(int $status, string $reason): array
{
    return ['error' => ['code' => $status, 'message' => 'refused', 'errors' => [['reason' => $reason, 'domain' => 'youtube.playlistItem']]]];
}

test('the uploaded video is added to the playlist the post picked', function () {
    Http::fake([YOUTUBE_PLAYLIST_ITEMS_URL => Http::response(['id' => 'item-1', 'snippet' => ['playlistId' => 'PLpicked']])]);

    runAddYouTubeVideoToPlaylist($this->post)->assertNotReleased();

    $inserts = playlistInserts();

    expect($inserts)->toHaveCount(1)
        ->and($inserts[0]->method())->toBe('POST')
        ->and($inserts[0]->url())->toContain('part=snippet')
        ->and(data_get($inserts[0]->data(), 'snippet.playlistId'))->toBe('PLpicked')
        ->and(data_get($inserts[0]->data(), 'snippet.resourceId'))->toBe(['kind' => 'youtube#video', 'videoId' => 'short-id'])
        ->and(YouTubePlaylist::warning($this->post->fresh()->error_context))->toBeNull()
        ->and($this->post->fresh()->publish_status)->toBe(PublishStatus::Published);
});

test('a post that never picked a playlist joins its channel default playlist', function () {
    $this->post->update(['meta' => ['title' => 'A short']]);
    Http::fake([YOUTUBE_PLAYLIST_ITEMS_URL => Http::response(['id' => 'item-1'])]);

    runAddYouTubeVideoToPlaylist($this->post);

    expect(data_get(playlistInserts()[0]->data(), 'snippet.playlistId'))->toBe('PLdefault');
});

test('a post that picked no playlist is not added to one, even with a channel default', function () {
    $this->post->update(['meta' => ['title' => 'A short', 'playlist_id' => YouTubePlaylist::NONE]]);
    Http::fake();

    runAddYouTubeVideoToPlaylist($this->post);

    expect(playlistInserts())->toBe([])
        ->and($this->post->fresh()->error_context)->toBeNull();
});

test('a refused playlist leaves a warning and keeps the post published, without uploading again', function (int $status, string $reason, PlaylistWarning $warning) {
    Http::fake([YOUTUBE_PLAYLIST_ITEMS_URL => Http::response(youTubeRefusal($status, $reason), $status)]);

    runAddYouTubeVideoToPlaylist($this->post)->assertNotReleased();

    $post = $this->post->fresh();

    expect($post->publish_status)->toBe(PublishStatus::Published)
        ->and($post->platform_post_id)->toBe('short-id')
        ->and(YouTubePlaylist::warning($post->error_context))->toBe($warning)
        ->and(PostCardResource::make($post)->resolve())->toMatchArray(['youtube_playlist_warning' => $warning->value, 'failure' => null])
        ->and(Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/upload/youtube/v3/videos'))->isEmpty())->toBeTrue();

    Queue::assertNotPushed(PublishToSocialPlatform::class);
})->with([
    'a playlist YouTube cannot find' => [404, 'playlistNotFound', PlaylistWarning::NotFound],
    'a playlist the channel may not change' => [403, 'playlistItemsNotAccessible', PlaylistWarning::Forbidden],
    'the daily quota' => [403, 'quotaExceeded', PlaylistWarning::DailyLimit],
    'an invalid request' => [400, 'invalidValue', PlaylistWarning::Failed],
]);

test('a YouTube server error tries the playlist again a minute later', function () {
    Http::fake([YOUTUBE_PLAYLIST_ITEMS_URL => Http::response(youTubeRefusal(503, 'backendError'), 503)]);

    runAddYouTubeVideoToPlaylist($this->post)->assertReleased(delay: AddYouTubeVideoToPlaylist::RETRY_AFTER_SECONDS);

    expect($this->post->fresh()->error_context)->toBeNull();
});

test('the last try after server errors leaves a warning', function () {
    Http::fake([YOUTUBE_PLAYLIST_ITEMS_URL => Http::response(youTubeRefusal(503, 'backendError'), 503)]);

    runAddYouTubeVideoToPlaylist($this->post, attempt: 3)->assertNotReleased();

    expect(YouTubePlaylist::warning($this->post->fresh()->error_context))->toBe(PlaylistWarning::Failed)
        ->and($this->post->fresh()->publish_status)->toBe(PublishStatus::Published);
});

test('a channel disconnected meanwhile leaves a warning without calling YouTube', function () {
    $this->account->update(['status' => AccountStatus::Disconnected]);
    Http::fake();

    runAddYouTubeVideoToPlaylist($this->post);

    expect(playlistInserts())->toBe([])
        ->and(YouTubePlaylist::warning($this->post->fresh()->error_context))->toBe(PlaylistWarning::Failed);
});

test('a job that fails for any other reason leaves a warning on the published post', function () {
    (new AddYouTubeVideoToPlaylist($this->post))->failed(new RuntimeException('boom'));

    expect(YouTubePlaylist::warning($this->post->fresh()->error_context))->toBe(PlaylistWarning::Failed)
        ->and($this->post->fresh()->publish_status)->toBe(PublishStatus::Published);
});

test('a post that is not a published youtube video is left alone', function () {
    $this->post->forceFill(['publish_status' => PublishStatus::Failed])->save();
    Http::fake();

    runAddYouTubeVideoToPlaylist($this->post);

    expect(playlistInserts())->toBe([]);
});

test('the job runs on the youtube queue, once per post', function () {
    $job = new AddYouTubeVideoToPlaylist($this->post);

    expect($job->queue)->toBe($this->post->platform->queue())
        ->and($job->uniqueId())->toBe($this->post->id);
});
