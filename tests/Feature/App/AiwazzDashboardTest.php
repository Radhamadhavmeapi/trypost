<?php

declare(strict_types=1);

use App\Models\Post;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

// AiWazz: the read-only home dashboard.

test('guests are sent to the login page', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('the dashboard counts and lists only the current workspace posts', function () {
    $workspace = Workspace::factory()->create();
    $user = workspaceMember($workspace, 'admin');

    Post::factory()->scheduled()->count(2)->create(['workspace_id' => $workspace->id, 'user_id' => $user->id]);
    Post::factory()->published()->count(3)->create(['workspace_id' => $workspace->id, 'user_id' => $user->id]);
    Post::factory()->draft()->create(['workspace_id' => $workspace->id, 'user_id' => $user->id]);
    Post::factory()->failed()->create(['workspace_id' => $workspace->id, 'user_id' => $user->id]);

    // Another workspace's posts never show up.
    Post::factory()->scheduled()->count(4)->create();

    $this->actingAs($user)
        ->get(route('aiwazz.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/AiwazzDashboard')
            ->where('stats.scheduled', 2)
            ->where('stats.published', 3)
            ->where('stats.drafts', 1)
            ->where('stats.failed', 1)
            ->has('series.published', 30)
            ->has('series.scheduled', 14)
            ->has('series.failed', 14)
            ->has('upcoming', 2)
            ->has('recent', 4)
            ->has('upcoming.0', fn (Assert $post) => $post
                ->where('status', 'scheduled')
                ->hasAll(['id', 'excerpt', 'at', 'platform', 'channel', 'avatar'])
            )
        );
});

test('a member of another workspace cannot see it on the dashboard', function () {
    $workspace = Workspace::factory()->create();
    $outsider = workspaceOutsider($workspace);

    $this->actingAs($outsider)->get(route('aiwazz.dashboard'))->assertForbidden();
});
