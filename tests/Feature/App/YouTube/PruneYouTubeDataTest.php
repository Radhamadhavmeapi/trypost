<?php

declare(strict_types=1);

use App\Actions\YouTube\PruneYouTubeData;
use App\Enums\SocialAccount\Status;
use App\Jobs\Analytics\BootstrapAccountAnalytics;
use App\Jobs\Analytics\CollectAccountDailySnapshot;
use App\Models\AnalyticsAccountDailySnapshot;
use App\Models\AnalyticsPublication;
use App\Models\AnalyticsPublicationDailySnapshot;
use App\Models\AnalyticsSyncState;
use App\Models\Media;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake();
    // Only the calls to Google: the job that deletes media files must run.
    Queue::fake([BootstrapAccountAnalytics::class, CollectAccountDailySnapshot::class]);
});

function pruneYouTubeChannel(array $attributes = []): SocialAccount
{
    $thumbnail = 'social-accounts/'.Str::uuid().'.jpg';
    Storage::put($thumbnail, 'image');

    return SocialAccount::factory()->youtube()->create(['avatar_url' => $thumbnail, ...$attributes]);
}

function pruneYouTubeRevoked(int $days, Status $status = Status::Disconnected): SocialAccount
{
    return pruneYouTubeChannel(['status' => $status, 'disconnected_at' => now()->subDays($days)]);
}

/**
 * @return array<string, Model>
 */
function pruneYouTubeAnalytics(SocialAccount $account): array
{
    $identity = [
        'workspace_id' => $account->workspace_id,
        'social_account_id' => $account->id,
        'social_account_key' => $account->id,
        'network' => $account->platform->network(),
        'platform' => $account->platform,
        'platform_user_id' => $account->platform_user_id,
        'account_avatar_url' => $account->avatar_url,
    ];
    $publication = AnalyticsPublication::factory()->create($identity);

    return [
        'publication' => $publication,
        'metrics' => AnalyticsPublicationDailySnapshot::factory()->create(['publication_id' => $publication->id]),
        'snapshot' => AnalyticsAccountDailySnapshot::factory()->create($identity),
        'state' => AnalyticsSyncState::factory()->forAccount($account)->create(),
    ];
}

function pruneYouTubeRemaining(array $rows): int
{
    return collect($rows)->filter(fn (Model $row): bool => $row->fresh() !== null)->count();
}

test('the data a disconnected youtube channel leaves behind is deleted on the next run', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $channel = pruneYouTubeChannel(['workspace_id' => $workspace->id]);
    $thumbnail = $channel->getRawOriginal('avatar_url');
    $rows = pruneYouTubeAnalytics($channel);

    $this->actingAs($user)->delete(route('app.channels.disconnect', $channel))->assertRedirect();

    Storage::assertMissing($thumbnail);
    expect(pruneYouTubeRemaining($rows))->toBe(4);

    $this->artisan('youtube:prune-data')->assertSuccessful();

    expect(pruneYouTubeRemaining($rows))->toBe(0);
});

test('a channel whose access stays revoked is deleted with its posts, media and analytics', function (Status $status) {
    $channel = pruneYouTubeRevoked(PruneYouTubeData::REVOKED_AFTER_DAYS, $status);
    $thumbnail = $channel->getRawOriginal('avatar_url');
    $rows = pruneYouTubeAnalytics($channel);
    $post = Post::factory()->forAccount($channel)->published()->create();
    $media = Media::factory()->ownedByPost($post)->create();
    Storage::put($media->path, 'bytes');

    $result = PruneYouTubeData::execute();

    expect($result)->toBe(['channels' => 1, 'publications' => 1, 'snapshots' => 1, 'sync_states' => 1, 'failed' => 0])
        ->and($channel->fresh())->toBeNull()
        ->and($post->fresh())->toBeNull()
        ->and($media->fresh())->toBeNull()
        ->and(pruneYouTubeRemaining($rows))->toBe(0);
    Storage::assertMissing($media->path);
    Storage::assertMissing($thumbnail);
})->with([Status::Disconnected, Status::TokenExpired]);

test('the deletion leaves days to spare before day 30', function () {
    expect(PruneYouTubeData::REVOKED_AFTER_DAYS)->toBeLessThanOrEqual(27);
});

test('connected channels and recently revoked ones keep everything', function () {
    $connected = pruneYouTubeChannel();
    $recent = pruneYouTubeRevoked(PruneYouTubeData::REVOKED_AFTER_DAYS - 1);
    $rows = [...array_values(pruneYouTubeAnalytics($connected)), ...array_values(pruneYouTubeAnalytics($recent))];
    $post = Post::factory()->forAccount($recent)->scheduled()->create();

    PruneYouTubeData::execute();

    expect($connected->fresh())->not->toBeNull()
        ->and($recent->fresh())->not->toBeNull()
        ->and($post->fresh())->not->toBeNull()
        ->and(pruneYouTubeRemaining($rows))->toBe(8);
    Storage::assertExists($connected->getRawOriginal('avatar_url'));
});

test('other networks are never touched', function () {
    $revoked = SocialAccount::factory()->instagram()->create([
        'status' => Status::Disconnected,
        'disconnected_at' => now()->subYear(),
        'avatar_url' => 'social-accounts/'.Str::uuid().'.jpg',
    ]);
    $gone = SocialAccount::factory()->instagram()->create();
    $rows = [...array_values(pruneYouTubeAnalytics($revoked)), ...array_values(pruneYouTubeAnalytics($gone))];
    $gone->delete();

    PruneYouTubeData::execute();

    expect($revoked->fresh())->not->toBeNull()
        ->and(pruneYouTubeRemaining($rows))->toBe(8);
});

test('history of a channel connected again in the same workspace is kept, elsewhere it is not', function () {
    $old = pruneYouTubeChannel();
    $rows = pruneYouTubeAnalytics($old);
    $old->delete();
    $elsewhere = pruneYouTubeChannel(['platform_user_id' => $old->platform_user_id]);
    $elsewhereRows = pruneYouTubeAnalytics($elsewhere);
    $elsewhere->delete();
    pruneYouTubeChannel(['workspace_id' => $old->workspace_id, 'platform_user_id' => $old->platform_user_id]);

    PruneYouTubeData::execute();

    expect(pruneYouTubeRemaining($rows))->toBe(4)
        ->and(pruneYouTubeRemaining($elsewhereRows))->toBe(0);
});

test('a dry run counts the data and deletes nothing', function () {
    $revoked = pruneYouTubeRevoked(40);
    $gone = pruneYouTubeChannel();
    $rows = [...array_values(pruneYouTubeAnalytics($revoked)), ...array_values(pruneYouTubeAnalytics($gone))];
    $gone->delete();

    $this->artisan('youtube:prune-data --dry-run')
        ->expectsOutputToContain('1 revoked channel(s), 2 video record(s), 2 channel snapshot(s) and 2 sync state(s) would be deleted.')
        ->assertSuccessful();

    expect($revoked->fresh())->not->toBeNull()
        ->and(pruneYouTubeRemaining($rows))->toBe(8);
});

test('one channel that cannot be deleted is reported and does not stop the others', function () {
    $stuck = pruneYouTubeRevoked(40);
    $other = pruneYouTubeRevoked(40);
    SocialAccount::deleting(function (SocialAccount $account) use ($stuck): void {
        throw_if($account->is($stuck), new RuntimeException('stuck'));
    });

    $this->artisan('youtube:prune-data')->assertFailed();

    expect($stuck->fresh())->not->toBeNull()
        ->and($other->fresh())->toBeNull();
});

test('the prune is scheduled daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'youtube:prune-data'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 4 * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
});
