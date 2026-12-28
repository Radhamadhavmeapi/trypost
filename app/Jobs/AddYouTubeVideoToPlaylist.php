<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\YouTube\PlaylistWarning;
use App\Exceptions\TokenExpiredException;
use App\Models\Post;
use App\Services\Social\ConnectionVerifier;
use App\Services\Social\YouTubePublisher;
use App\Support\Social\YouTubePlaylist;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Adds a video TryPost uploaded to YouTube to the playlist picked for it
 * (`playlistItems.insert`). The video is already live and is never uploaded
 * again: a playlist YouTube refused leaves a warning on the post, never a
 * failure.
 */
class AddYouTubeVideoToPlaylist implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const int RETRY_AFTER_SECONDS = 60;

    /** A YouTube server error is tried again twice, a minute apart. */
    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    /** The token refresh and the insert, up to 120s each (HasSocialHttpClient). */
    public int $timeout = 300;

    public int $uniqueFor = 3600;

    public function __construct(public Post $post)
    {
        $this->onQueue($post->platform->queue());
    }

    public function uniqueId(): string
    {
        return $this->post->id;
    }

    public function handle(YouTubePublisher $publisher): void
    {
        $this->post->refresh();

        if (! YouTubePlaylist::isAwaitedBy($this->post)) {
            return;
        }

        $account = $this->post->socialAccount()->connected()->first();

        if (blank($account)) {
            YouTubePlaylist::recordWarning($this->post, PlaylistWarning::Failed);

            return;
        }

        try {
            if ($account->needsProactiveTokenRefresh()) {
                app(ConnectionVerifier::class)->refreshToken($account);
                $this->post->unsetRelation('socialAccount');
            }

            $publisher->addToPlaylist($this->post, (string) YouTubePlaylist::chosenFor($this->post));
        } catch (TokenExpiredException) {
            YouTubePlaylist::recordWarning($this->post, PlaylistWarning::Failed);
        } catch (GoogleServiceException $exception) {
            $this->settle($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $post = Post::find($this->post->id);

        if (filled($post) && YouTubePlaylist::isAwaitedBy($post)) {
            YouTubePlaylist::recordWarning($post, PlaylistWarning::Failed);
        }
    }

    /** A server error tries again a minute later; any other refusal stays on the post. */
    private function settle(GoogleServiceException $exception): void
    {
        $status = (int) $exception->getCode();

        if ($status >= Response::HTTP_INTERNAL_SERVER_ERROR && $this->attempts() < $this->tries) {
            $this->release(self::RETRY_AFTER_SECONDS);

            return;
        }

        YouTubePlaylist::recordWarning(
            $this->post,
            YouTubePlaylist::warningFor($status, (string) data_get($exception->getErrors(), '0.reason', '')),
        );
    }
}
