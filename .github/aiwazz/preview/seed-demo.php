<?php

declare(strict_types=1);

/*
 * AiWazz Publish: demo data for the GitHub Actions preview ONLY.
 *
 * Mounted into the throwaway preview container and run once:
 *   docker compose exec -T app php aiwazz-seed-demo.php
 *
 * It uses plain Eloquent (no factories: the production image ships without
 * Faker), fakes every outgoing call, and refuses to run anywhere that looks
 * like a real install.
 */

use App\Enums\Post\ScheduleMode;
use App\Enums\Post\Status as PostStatus;
use App\Enums\PostPlatform\ContentType;
use App\Enums\SocialAccount\Platform;
use App\Enums\SocialAccount\Status as AccountStatus;
use App\Models\Account;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$appUrl = (string) config('app.url');
if (str_contains($appUrl, 'aiwazz.in') || ! str_starts_with($appUrl, 'http://localhost')) {
    fwrite(STDERR, "Refusing to seed demo data: APP_URL is not a local preview ({$appUrl}).\n");
    exit(1);
}

// Nothing leaves the container while seeding.
Http::preventStrayRequests();
Http::fake();
Bus::fake();
Mail::fake();
Notification::fake();

$password = getenv('DEMO_PASSWORD') ?: 'preview-password';
$tz = 'Asia/Kolkata';

$result = DB::transaction(function () use ($password, $tz): array {
    $account = Account::create(['name' => 'AiWazz']);

    $user = User::create([
        'name' => 'Ankit Sharma',
        'email' => 'demo@aiwazz.test',
        'password' => Hash::make($password),
        'email_verified_at' => now(),
        'account_id' => $account->id,
        'referral_source' => 'google',
        'timezone' => $tz,
        'theme' => 'system',
        'locale' => 'en',
    ]);
    $account->update(['owner_id' => $user->id]);

    $channels = [
        'MeAPI' => [Platform::LinkedIn, Platform::X, Platform::Instagram, Platform::Facebook],
        'WBoTCRM' => [Platform::LinkedIn, Platform::Instagram, Platform::Threads],
        'WaBaCRM' => [Platform::Facebook, Platform::Instagram, Platform::X],
    ];

    $scopes = [
        Platform::LinkedIn->value => ['openid', 'profile', 'email', 'w_member_social'],
        Platform::X->value => ['tweet.read', 'tweet.write', 'users.read', 'media.write', 'offline.access'],
        Platform::Instagram->value => ['instagram_business_basic', 'instagram_business_content_publish', 'instagram_business_manage_insights'],
        Platform::Facebook->value => ['public_profile', 'pages_show_list', 'pages_read_engagement', 'pages_manage_posts', 'read_insights'],
        Platform::Threads->value => ['threads_basic', 'threads_content_publish', 'threads_manage_insights'],
    ];

    $captions = [
        'Send WhatsApp campaigns to 10,000 customers in one click. No code, no hassle. 🚀',
        'New: AI replies that sound like your team. Try it free this week.',
        'How a Pune bakery tripled repeat orders with WhatsApp reminders. Full story on our blog.',
        '5 message templates that get approved by Meta on the first try. Save this post 📌',
        'Your inbox, your team, one dashboard. Shared WhatsApp inbox is live.',
        'Webinar Thursday 4 PM IST: automating order updates for D2C brands.',
        'Behind the scenes: how we keep delivery rates above 98%.',
        'Festive sale tip: schedule your broadcast for 7 PM, when open rates peak.',
        'Customer love 💙 "Setup took 10 minutes and support was instant."',
        'API docs refreshed: send your first message in 3 lines of code.',
        'Hindi, Hinglish or English: your bot now replies in the customer\'s language.',
        'Monthly product roundup: 12 improvements you asked for.',
    ];

    $workspaces = [];
    $i = 0;
    foreach ($channels as $name => $platforms) {
        $workspace = Workspace::create([
            'account_id' => $account->id,
            'user_id' => $user->id,
            'name' => $name,
        ]);
        $workspace->members()->attach($user->id, ['is_admin' => true, 'requires_approval' => false]);
        $workspaces[$name] = $workspace;

        $accounts = [];
        foreach ($platforms as $platform) {
            $handle = strtolower($name);
            $accounts[] = SocialAccount::create([
                'workspace_id' => $workspace->id,
                'platform' => $platform,
                'platform_user_id' => (string) Str::uuid(),
                'username' => $handle,
                'display_name' => $name,
                'access_token' => Str::random(40),
                'refresh_token' => Str::random(40),
                'token_expires_at' => now()->addDays(60),
                'scopes' => $scopes[$platform->value],
                'meta' => [],
                'status' => AccountStatus::Connected,
                'timezone' => $tz,
            ]);
        }

        // Fewer posts in the two secondary workspaces.
        $days = $name === 'MeAPI' ? range(-14, 24) : range(-6, 10, 2);
        foreach ($days as $offset) {
            foreach ($accounts as $k => $social) {
                if (($offset + $k) % 3 !== 0) {
                    continue;
                }
                // $offset is negative for past days; keep the index positive.
                $hour = [9, 11, 13, 16, 19][($offset + $k + 100) % 5];
                $at = now($tz)->startOfDay()->addDays($offset)->setTime($hour, [0, 15, 30, 45][$k % 4]);
                $caption = $captions[$i++ % count($captions)];

                $status = match (true) {
                    $offset < 0 && ($i % 9 === 0) => PostStatus::Failed,
                    $offset < 0 => PostStatus::Published,
                    $i % 7 === 0 => PostStatus::Draft,
                    default => PostStatus::Scheduled,
                };

                // forceCreate like upstream's CreateChannelPost: social_account_id is
                // deliberately not fillable, so create() would drop it silently.
                Post::forceCreate([
                    'post_group_id' => (string) Str::uuid7(),
                    'workspace_id' => $workspace->id,
                    'user_id' => $user->id,
                    'social_account_id' => $social->id,
                    'platform' => $social->platform,
                    'content_type' => ContentType::defaultFor($social->platform),
                    'content' => $caption,
                    'media' => [],
                    'meta' => [],
                    'status' => $status,
                    'schedule_mode' => $i % 4 === 0 ? ScheduleMode::Queue : ScheduleMode::Custom,
                    'scheduled_at' => $status === PostStatus::Draft ? null : $at->utc(),
                    'published_at' => $status === PostStatus::Published ? $at->utc() : null,
                    'error_message' => $status === PostStatus::Failed ? 'The network rejected the image size. Try a 1080 × 1350 image.' : null,
                ]);
            }
        }
    }

    if (Post::query()->whereNull('social_account_id')->exists()) {
        throw new RuntimeException('Demo posts must belong to a channel (per-channel counts would read 0).');
    }

    $user->update(['current_workspace_id' => $workspaces['MeAPI']->id]);

    // An OAuth client so the preview can open the MCP "Authorize application" screen.
    $clientId = (string) Str::uuid();
    DB::table('oauth_clients')->insert([
        'id' => $clientId,
        'name' => 'Claude',
        'secret' => null,
        'provider' => null,
        'redirect_uris' => json_encode(['http://localhost:9999/callback']),
        'grant_types' => json_encode(['authorization_code', 'refresh_token']),
        'revoked' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return [
        'email' => $user->email,
        'clientId' => $clientId,
        'workspaces' => array_keys($workspaces),
        'posts' => Post::count(),
        'channels' => SocialAccount::count(),
    ];
});

echo 'AIWAZZ_SEED='.json_encode($result).PHP_EOL;
