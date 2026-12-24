<?php

declare(strict_types=1);

namespace App\Actions\YouTube;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * AiWazz: deletes our copies of YouTube channel thumbnails (`uploadFromUrl`
 * stores each under its own random name) once no channel uses them.
 */
class DeleteChannelThumbnail
{
    /**
     * @param  array<int, string|null>  $thumbnails  stored paths, or the public URLs analytics rows keep
     */
    public static function afterCommit(array $thumbnails): void
    {
        $paths = collect($thumbnails)
            ->map(fn (?string $thumbnail): ?string => preg_match('#social-accounts/[0-9a-f-]{36}\.(?:png|gif|webp|jpg)$#', (string) $thumbnail, $match) === 1 ? $match[0] : null)
            ->filter()
            ->unique()
            ->values();

        if ($paths->isEmpty()) {
            return;
        }

        DB::afterCommit(function () use ($paths): void {
            rescue(function () use ($paths): void {
                $inUse = SocialAccount::query()->whereIn('avatar_url', $paths)->toBase()->pluck('avatar_url');

                Storage::delete($paths->diff($inUse)->values()->all());
            });
        });
    }
}
