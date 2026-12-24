<?php

declare(strict_types=1);

namespace App\Actions\Post;

use App\Actions\Media\DeleteOwnedMedia;
use App\Enums\Post\PublishStatus;
use App\Enums\Post\Status;
use App\Models\Media;
use App\Models\Post;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Deletes the media files of posts published before the cutoff and keeps the
 * posts: text, link, labels, notes and analytics stay. A post still carrying a
 * recurrence rule keeps its media, since its next occurrence copies them.
 */
class PrunePublishedPostMedia
{
    public const int CHUNK = 100;

    /**
     * @return array{posts: int, files: int, bytes: int}
     */
    public static function execute(CarbonInterface $cutoff, bool $dryRun = false): array
    {
        if ($dryRun) {
            $media = Media::query()->whereIn('post_id', self::expired($cutoff)->select('id'));

            return [
                'posts' => self::expired($cutoff)->count(),
                'files' => (clone $media)->count(),
                'bytes' => (int) (clone $media)->sum('size'),
            ];
        }

        $result = ['posts' => 0, 'files' => 0, 'bytes' => 0];

        self::expired($cutoff)->select('id')->chunkById(self::CHUNK, function (Collection $posts) use (&$result, $cutoff): void {
            foreach ($posts->modelKeys() as $postId) {
                $pruned = DB::transaction(fn (): ?array => self::prune($postId, $cutoff));

                if ($pruned !== null) {
                    $result['posts']++;
                    $result['files'] += $pruned['files'];
                    $result['bytes'] += $pruned['bytes'];
                }
            }
        });

        return $result;
    }

    /**
     * @return Builder<Post>
     */
    private static function expired(CarbonInterface $cutoff): Builder
    {
        return Post::query()
            ->where('status', Status::Published)
            ->where('publish_status', PublishStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<', $cutoff)
            ->whereNull('recurrence_frequency')
            ->whereHas('ownedMedia');
    }

    /**
     * @return array{files: int, bytes: int}|null null when the post stopped matching
     */
    private static function prune(string $postId, CarbonInterface $cutoff): ?array
    {
        $post = self::expired($cutoff)->whereKey($postId)->lockForUpdate()->first();

        if ($post === null) {
            return null;
        }

        $owned = Media::query()->where('post_id', $post->id);
        $totals = ['files' => (clone $owned)->count(), 'bytes' => (int) (clone $owned)->sum('size')];

        DeleteOwnedMedia::forPosts([$post->id]);

        $post->media = [];
        $post->meta = self::withoutReplyMedia($post->meta);
        $post->timestamps = false;
        $post->saveQuietly();

        return $totals;
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<string, mixed>|null
     */
    private static function withoutReplyMedia(?array $meta): ?array
    {
        if (! is_array(data_get($meta, 'thread_replies'))) {
            return $meta;
        }

        $meta['thread_replies'] = array_map(
            fn (mixed $reply): mixed => is_array($reply) && array_key_exists('media', $reply) ? [...$reply, 'media' => []] : $reply,
            $meta['thread_replies'],
        );

        return $meta;
    }
}
