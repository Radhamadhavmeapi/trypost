<?php

declare(strict_types=1);

namespace App\Actions\SocialAccount;

use App\Models\SocialAccount;
use App\Services\Social\YouTubePublisher;
use Illuminate\Support\Facades\Cache;

class ListYouTubePlaylists
{
    /**
     * @return array{playlists: list<array{id: string, title: string}>, truncated: bool}
     */
    public static function execute(SocialAccount $account): array
    {
        $result = app(YouTubePublisher::class)->playlists($account);

        return [
            'playlists' => array_values(array_filter(
                $result['playlists'],
                fn (array $playlist): bool => $playlist['id'] !== '',
            )),
            'truncated' => $result['truncated'],
        ];
    }

    /**
     * The playlists the web composer shows, kept for five minutes per channel.
     *
     * @return array{playlists: list<array{id: string, title: string}>, truncated: bool}
     */
    public static function cached(SocialAccount $account): array
    {
        return Cache::remember(self::cacheKey($account->id), now()->addMinutes(5), fn (): array => self::execute($account));
    }

    /**
     * Reads the playlists from YouTube and replaces the cached copy.
     *
     * @return array{playlists: list<array{id: string, title: string}>, truncated: bool}
     */
    public static function refresh(SocialAccount $account): array
    {
        $playlists = self::execute($account);

        Cache::put(self::cacheKey($account->id), $playlists, now()->addMinutes(5));

        return $playlists;
    }

    public static function forget(string $accountId): void
    {
        Cache::forget(self::cacheKey($accountId));
    }

    private static function cacheKey(string $accountId): string
    {
        return "youtube:playlists:{$accountId}";
    }
}
