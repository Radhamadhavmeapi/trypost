<?php

declare(strict_types=1);

use App\Enums\Post\PublishStatus;
use App\Enums\Post\RecurrenceFrequency;
use App\Models\AnalyticsPublication;
use App\Models\Media;
use App\Models\Post;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    config()->set('trypost.posts.media_retention_days', '2');
});

/** @return array{0: Post, 1: Media} */
function postWithStoredVideo(Post $post): array
{
    $media = Media::factory()->video()->ownedByPost($post)->stored()->create(['size' => 1048576]);
    $post->forceFill(['media' => [['id' => $media->id, 'path' => $media->path, 'mime_type' => $media->mime_type]]])->saveQuietly();

    return [$post, $media];
}

test('a post published past the media retention loses its files and keeps everything else', function () {
    [$post, $video] = postWithStoredVideo(Post::factory()->published()->create([
        'published_at' => now()->subDays(3),
        'content' => 'Kept text',
    ]));
    $cover = Media::factory()->ownedByPost($post)->stored()->create();
    $reply = Media::factory()->ownedByPost($post)->stored()->create();
    $post->forceFill(['meta' => ['title' => 'Kept title', 'thread_replies' => [['text' => 'Kept reply', 'media' => [['id' => $reply->id]]]]]])->saveQuietly();
    $publication = AnalyticsPublication::factory()->create(['workspace_id' => $post->workspace_id, 'post_id' => $post->id]);
    $before = $post->fresh();

    $this->artisan('posts:prune-media')->expectsOutputToContain('3 file(s) of 1 published post(s)')->assertExitCode(0);

    $after = $post->fresh();

    expect($after)->not->toBeNull()
        ->and($after->media)->toBe([])
        ->and($after->content)->toBe('Kept text')
        ->and($after->platform_url)->toBe($before->platform_url)
        ->and($after->meta)->toEqual(['title' => 'Kept title', 'thread_replies' => [['text' => 'Kept reply', 'media' => []]]])
        ->and($after->updated_at->equalTo($before->updated_at))->toBeTrue()
        ->and($publication->fresh()->post_id)->toBe($post->id)
        ->and(Media::query()->where('post_id', $post->id)->exists())->toBeFalse();

    foreach ([$video, $cover, $reply] as $file) {
        Storage::assertMissing($file->path);
    }
});

test('failed, scheduled, draft, recent, unconfirmed and recurring posts keep their media', function () {
    $old = now()->subDays(30);
    $kept = [
        Post::factory()->failed()->create(['created_at' => $old, 'published_at' => $old]),
        Post::factory()->scheduled()->create(['created_at' => $old]),
        Post::factory()->draft()->create(['created_at' => $old]),
        Post::factory()->published()->create(['published_at' => now()->subDays(2)->addMinutes(5)]),
        Post::factory()->published()->create(['published_at' => $old, 'publish_status' => PublishStatus::PendingReview]),
        Post::factory()->published()->create([
            'published_at' => $old,
            'recurrence_interval' => 1,
            'recurrence_frequency' => RecurrenceFrequency::cases()[0],
            'recurrence_remaining' => 3,
        ]),
    ];
    $stored = array_map(postWithStoredVideo(...), $kept);
    [, $expired] = postWithStoredVideo(Post::factory()->published()->create(['published_at' => now()->subDays(2)->subMinutes(5)]));

    $this->artisan('posts:prune-media')->expectsOutputToContain('1 file(s) of 1 published post(s)')->assertExitCode(0);

    foreach ($stored as [$post, $media]) {
        Storage::assertExists($media->path);
        expect($media->fresh())->not->toBeNull()
            ->and($post->fresh()->media)->toHaveCount(1);
    }
    Storage::assertMissing($expired->path);
});

test('a dry run counts the files and their size and deletes nothing', function () {
    [$post, $media] = postWithStoredVideo(Post::factory()->published()->create(['published_at' => now()->subDays(3)]));

    $this->artisan('posts:prune-media --dry-run')
        ->expectsOutputToContain('1 file(s) of 1 published post(s), 1.0 MB, would be deleted.')
        ->assertExitCode(0);

    Storage::assertExists($media->path);
    expect($post->fresh()->media)->toHaveCount(1);
});

test('without a media retention nothing is deleted', function (?string $value) {
    config()->set('trypost.posts.media_retention_days', $value);
    [, $media] = postWithStoredVideo(Post::factory()->published()->create(['published_at' => now()->subDays(300)]));

    $this->artisan('posts:prune-media')->assertExitCode(0);

    Storage::assertExists($media->path);
})->with([null, '']);

test('an invalid media retention is rejected and deletes nothing', function (mixed $value) {
    config()->set('trypost.posts.media_retention_days', $value);
    [, $media] = postWithStoredVideo(Post::factory()->published()->create(['published_at' => now()->subDays(300)]));

    $this->artisan('posts:prune-media')->assertExitCode(1);

    Storage::assertExists($media->path);
})->with([0, '0', '-2', 'abc', '1.5']);

test('the media prune is scheduled hourly', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'posts:prune-media'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
});

test('the privacy policy states the configured media retention', function () {
    config()->set('trypost.posts.history_retention_days', 30);

    $this->get('/legal/privacy')->assertOk()
        ->assertSeeText('the media files are deleted automatically 2 days after publication and the posts 30 days after publication.');

    config()->set('trypost.posts.media_retention_days', null);

    $this->get('/legal/privacy')->assertOk()
        ->assertSeeText('they are deleted automatically 30 days after publication.')
        ->assertDontSeeText('the media files are deleted automatically');
});
