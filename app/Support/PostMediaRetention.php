<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * How long a published post keeps its media files. Not set, the media stays as
 * long as the post itself (PostHistoryRetention).
 */
class PostMediaRetention
{
    public static function days(): ?int
    {
        $value = config('trypost.posts.media_retention_days');

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $value = is_int($value) ? (string) $value : $value;

        if (! is_string($value) || preg_match('/^[0-9]+$/', trim($value)) !== 1 || (int) $value < 1) {
            throw new InvalidArgumentException('POST_MEDIA_RETENTION_DAYS must be empty or a whole number of days, 1 or more.');
        }

        return (int) $value;
    }
}
