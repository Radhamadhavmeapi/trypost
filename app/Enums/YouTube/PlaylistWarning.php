<?php

declare(strict_types=1);

namespace App\Enums\YouTube;

/**
 * Why YouTube did not add a video that is already live to the playlist picked
 * for it (`playlistItems.insert`), kept in
 * `posts.error_context.youtube_playlist_warning`. The post stays published.
 *
 * @see https://developers.google.com/youtube/v3/docs/playlistItems/insert#errors
 */
enum PlaylistWarning: string
{
    case NotFound = 'not_found';
    case Forbidden = 'forbidden';
    case DailyLimit = 'daily_limit';
    case Failed = 'failed';
}
