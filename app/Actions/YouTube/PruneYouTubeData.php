<?php

declare(strict_types=1);

namespace App\Actions\YouTube;

use App\Actions\Analytics\ShowPostingStreak;
use App\Actions\Post\DeleteChannelPosts;
use App\Actions\Post\Queue\ReflowChannelQueue;
use App\Enums\SocialAccount\Platform;
use App\Models\AnalyticsAccountDailySnapshot;
use App\Models\AnalyticsPublication;
use App\Models\AnalyticsSyncState;
use App\Models\Scopes\SocialAccountOrderScope;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * AiWazz: keeps the promise of /legal/privacy that stored YouTube data is
 * deleted within 30 days of a disconnect or of access revoked at Google.
 *
 * 1. A YouTube channel whose access has stayed revoked or expired for
 *    REVOKED_AFTER_DAYS is removed exactly as Disconnect removes it.
 * 2. Analytics left behind by YouTube channels that are gone are deleted on
 *    the next run. Every other network keeps its history.
 */
class PruneYouTubeData
{
    /** Leaves days to spare before 30 for noticing the revocation and for a run that fails. */
    public const int REVOKED_AFTER_DAYS = 25;

    /**
     * @return array{channels: int, publications: int, snapshots: int, sync_states: int, failed: int}
     */
    public static function execute(bool $dryRun = false): array
    {
        $channelIds = self::revokedChannels()->pluck('id')->all();

        if ($dryRun) {
            return [
                'channels' => count($channelIds),
                'publications' => self::leftovers(AnalyticsPublication::class, $channelIds)->count(),
                'snapshots' => self::leftovers(AnalyticsAccountDailySnapshot::class, $channelIds)->count(),
                'sync_states' => self::leftovers(AnalyticsSyncState::class, $channelIds)->count(),
                'failed' => 0,
            ];
        }

        $deleted = 0;
        $failed = 0;

        foreach ($channelIds as $channelId) {
            try {
                $deleted += (int) self::deleteChannel($channelId);
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        return ['channels' => $deleted, ...self::deleteLeftovers(), 'failed' => $failed];
    }

    /**
     * @return Builder<SocialAccount>
     */
    private static function revokedChannels(): Builder
    {
        return SocialAccount::query()
            ->withoutGlobalScope(SocialAccountOrderScope::class)
            ->where('platform', Platform::YouTube)
            ->disconnected()
            ->where('disconnected_at', '<=', now()->subDays(self::REVOKED_AFTER_DAYS));
    }

    /** False when the channel was reconnected or removed since it was listed. */
    private static function deleteChannel(string $channelId): bool
    {
        return ReflowChannelQueue::withLock([$channelId], fn (): bool => DB::transaction(function () use ($channelId): bool {
            $channel = self::revokedChannels()->lockForUpdate()->find($channelId);

            if ($channel === null) {
                return false;
            }

            DeleteChannelPosts::forAccount($channel);
            $channel->delete();

            return true;
        }));
    }

    /**
     * @return array{publications: int, snapshots: int, sync_states: int}
     */
    private static function deleteLeftovers(): array
    {
        return DB::transaction(function (): array {
            $workspaceIds = self::leftovers(AnalyticsPublication::class)->distinct()->pluck('workspace_id');
            $thumbnails = self::leftovers(AnalyticsPublication::class)->distinct()->pluck('account_avatar_url')
                ->merge(self::leftovers(AnalyticsAccountDailySnapshot::class)->distinct()->pluck('account_avatar_url'));

            $counts = [
                // Their daily snapshots go with them (cascade).
                'publications' => self::leftovers(AnalyticsPublication::class)->delete(),
                'snapshots' => self::leftovers(AnalyticsAccountDailySnapshot::class)->delete(),
                'sync_states' => self::leftovers(AnalyticsSyncState::class)->delete(),
            ];

            $workspaceIds->each(fn (string $workspaceId) => ShowPostingStreak::forget($workspaceId));
            DeleteChannelThumbnail::afterCommit($thumbnails->all());

            return $counts;
        });
    }

    /**
     * YouTube rows whose channel is gone, plus those of `$channelIds`. Rows of an
     * identity the workspace has connected again are in use, so they stay.
     *
     * @param  class-string<AnalyticsPublication|AnalyticsAccountDailySnapshot|AnalyticsSyncState>  $model
     * @param  list<string>  $channelIds
     * @return Builder<covariant Model>
     */
    private static function leftovers(string $model, array $channelIds = []): Builder
    {
        $table = (new $model)->getTable();

        return $model::query()
            ->where("{$table}.network", Platform::YouTube->network())
            ->where(fn (Builder $query) => $query
                ->whereIn("{$table}.social_account_id", $channelIds)
                ->orWhere(fn (Builder $orphaned) => $orphaned
                    ->whereNull("{$table}.social_account_id")
                    ->whereNotExists(fn (QueryBuilder $connected) => $connected
                        ->selectRaw('1')
                        ->from('social_accounts')
                        ->where('social_accounts.platform', Platform::YouTube->value)
                        ->whereNotIn('social_accounts.id', $channelIds)
                        ->whereColumn('social_accounts.workspace_id', "{$table}.workspace_id")
                        ->whereColumn('social_accounts.platform_user_id', "{$table}.platform_user_id"))));
    }
}
