<?php

declare(strict_types=1);

namespace App\Support\Social;

use App\Enums\Post\Origin;
use App\Enums\Post\PublishStatus;
use App\Enums\SocialAccount\Platform;
use App\Enums\YouTube\PlaylistWarning;
use App\Models\Post;
use App\Models\SocialAccount;
use Symfony\Component\HttpFoundation\Response;

/**
 * The playlist a YouTube video joins once it is uploaded
 * (`AddYouTubeVideoToPlaylist`). A post picks it in `meta.playlist_id`: an id,
 * or `none` (a post's meta keeps no null value). A post that never picked one
 * takes its channel's default playlist (`social_accounts.meta.youtube_default_playlist_id`). Why YouTube
 * did not add the video is kept in posts.error_context; the post stays
 * published.
 */
final class YouTubePlaylist
{
    public const string WARNING = 'youtube_playlist_warning';

    public const string META_KEY = 'playlist_id';

    public const string DEFAULT_KEY = 'youtube_default_playlist_id';

    /** `meta.playlist_id` of a post that joins no playlist, whatever its channel's default. */
    public const string NONE = 'none';

    /** A YouTube playlist id: letters, digits, `-` and `_`. */
    public const string ID_PATTERN = '/^[A-Za-z0-9_-]{2,64}$/';

    /** The channel's default playlist, if one is set. */
    public static function defaultFor(?SocialAccount $account): ?string
    {
        $id = data_get($account?->meta, self::DEFAULT_KEY);

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * The playlist the post's video joins: the one the post picked, none when
     * it picked none, else the channel's default.
     */
    public static function chosenFor(Post $post): ?string
    {
        $meta = $post->meta ?? [];

        if (array_key_exists(self::META_KEY, $meta)) {
            $id = $meta[self::META_KEY];

            if ($id === self::NONE) {
                return null;
            }

            if (is_string($id) && $id !== '') {
                return $id;
            }
        }

        return self::defaultFor($post->socialAccount);
    }

    /** A YouTube video TryPost published, with a playlist to join. */
    public static function isAwaitedBy(Post $post): bool
    {
        return $post->platform === Platform::YouTube
            && $post->origin === Origin::TryPost
            && $post->publish_status === PublishStatus::Published
            && filled($post->platform_post_id)
            && self::chosenFor($post) !== null;
    }

    /**
     * Why YouTube did not add the video to its playlist, if it did not.
     *
     * @param  array<string, mixed>|null  $context
     */
    public static function warning(?array $context): ?PlaylistWarning
    {
        return PlaylistWarning::tryFrom((string) data_get($context, self::WARNING));
    }

    /**
     * The warning for a refusal YouTube answered with this status.
     *
     * @see https://developers.google.com/youtube/v3/docs/playlistItems/insert#errors
     */
    public static function warningFor(int $status, string $reason = ''): PlaylistWarning
    {
        if ($reason === 'quotaExceeded' || $status === Response::HTTP_TOO_MANY_REQUESTS) {
            return PlaylistWarning::DailyLimit;
        }

        return match ($status) {
            Response::HTTP_NOT_FOUND => PlaylistWarning::NotFound,
            Response::HTTP_FORBIDDEN => PlaylistWarning::Forbidden,
            default => PlaylistWarning::Failed,
        };
    }

    /** The warning sits next to the publication result, which publishing again clears. */
    public static function recordWarning(Post $post, PlaylistWarning $warning): void
    {
        $post->writePublication(['error_context' => [...($post->error_context ?? []), self::WARNING => $warning->value]]);
    }
}
