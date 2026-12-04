<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Enums\Post\Status as PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AiWazz Publish: the home dashboard. Read-only: it counts and lists the
 * current workspace's posts; channels come from the shared `channels` prop.
 */
final class AiwazzDashboardController extends Controller
{
    private const int CHART_DAYS = 30;

    private const int SPARK_DAYS = 14;

    private const int UPCOMING = 6;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        $this->authorize('view', $workspace);

        $timezone = $user->timezone ?: config('app.timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $since = $today->subDays(self::CHART_DAYS - 1);

        $posts = fn () => Post::query()->createdInTryPost()->where('workspace_id', $workspace->id);

        $published = $posts()
            ->where('status', PostStatus::Published)
            ->where('published_at', '>=', $since->utc())
            ->pluck('published_at')
            ->map(fn ($at): string => CarbonImmutable::parse($at)->setTimezone($timezone)->toDateString())
            ->countBy();

        $failed = $posts()
            ->where('status', PostStatus::Failed)
            ->where('updated_at', '>=', $since->utc())
            ->pluck('updated_at')
            ->map(fn ($at): string => CarbonImmutable::parse($at)->setTimezone($timezone)->toDateString())
            ->countBy();

        $scheduledAhead = $posts()
            ->where('status', PostStatus::Scheduled)
            ->where('scheduled_at', '>=', $today->utc())
            ->where('scheduled_at', '<', $today->addDays(self::SPARK_DAYS)->utc())
            ->pluck('scheduled_at')
            ->map(fn ($at): string => CarbonImmutable::parse($at)->setTimezone($timezone)->toDateString())
            ->countBy();

        $pastDays = collect(range(self::CHART_DAYS - 1, 0))->map(fn (int $back): string => $today->subDays($back)->toDateString());
        $nextDays = collect(range(0, self::SPARK_DAYS - 1))->map(fn (int $ahead): string => $today->addDays($ahead)->toDateString());

        $series = fn ($days, $counts): array => $days->map(fn (string $day): array => ['date' => $day, 'count' => (int) ($counts[$day] ?? 0)])->values()->all();

        $upcoming = $posts()
            ->with('socialAccount:id,platform,username,display_name,avatar_url')
            ->whereIn('status', [PostStatus::Scheduled, PostStatus::PendingApproval])
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->limit(self::UPCOMING)
            ->get(['id', 'social_account_id', 'platform', 'status', 'content', 'scheduled_at']);

        $recent = $posts()
            ->with('socialAccount:id,platform,username,display_name,avatar_url')
            ->whereIn('status', [PostStatus::Published, PostStatus::Failed])
            ->orderByDesc('updated_at')
            ->limit(self::UPCOMING)
            ->get(['id', 'social_account_id', 'platform', 'status', 'content', 'published_at', 'updated_at']);

        return Inertia::render('app/AiwazzDashboard', [
            'stats' => [
                'scheduled' => $posts()->where('status', PostStatus::Scheduled)->count(),
                'published' => (int) $published->sum(),
                'drafts' => $posts()->where('status', PostStatus::Draft)->count(),
                'failed' => (int) $failed->sum(),
                'pendingApproval' => $posts()->where('status', PostStatus::PendingApproval)->count(),
            ],
            'series' => [
                'published' => $series($pastDays, $published),
                'failed' => $series($pastDays->slice(-self::SPARK_DAYS), $failed),
                'scheduled' => $series($nextDays, $scheduledAhead),
            ],
            'upcoming' => $upcoming->map(fn (Post $post): array => $this->summary($post, $post->scheduled_at))->all(),
            'recent' => $recent->map(fn (Post $post): array => $this->summary($post, $post->published_at ?? $post->updated_at))->all(),
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Post $post, mixed $at): array
    {
        $account = $post->socialAccount;

        return [
            'id' => $post->id,
            'status' => $post->status->value,
            'excerpt' => Str::limit(trim(strip_tags((string) $post->content)), 120),
            'at' => $at?->toIso8601String(),
            'platform' => $post->platform?->value ?? $account?->platform->value,
            'channel' => $account ? ($account->display_name ?: $account->username) : null,
            'avatar' => $account?->avatar_url,
        ];
    }
}
