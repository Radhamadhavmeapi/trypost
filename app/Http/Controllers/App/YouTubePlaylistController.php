<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\SocialAccount\ListYouTubePlaylists;
use App\Enums\SocialAccount\Platform;
use App\Exceptions\TokenExpiredException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\YouTube\UpdateYouTubeDefaultPlaylistRequest;
use App\Models\SocialAccount;
use App\Support\Social\YouTubePlaylist;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class YouTubePlaylistController extends Controller
{
    /** The channel's own playlists (cached for five minutes), with its default playlist. */
    public function index(Request $request, SocialAccount $account): JsonResponse
    {
        $this->ensureYouTubeChannel($request, $account);
        $this->authorize('view', $account);
        $this->authorize('createPost', $request->user()->currentWorkspace);

        try {
            $playlists = ListYouTubePlaylists::cached($account);
        } catch (TokenExpiredException|GoogleServiceException|ConnectionException) {
            throw ValidationException::withMessages(['playlists' => __('channels.settings_page.youtube_playlists_failed')]);
        }

        return response()->json([
            ...$playlists,
            'default_playlist_id' => YouTubePlaylist::defaultFor($account),
        ]);
    }

    /** Sets or clears the playlist new posts of this channel pick. */
    public function updateDefault(UpdateYouTubeDefaultPlaylistRequest $request, SocialAccount $account): JsonResponse
    {
        $this->ensureYouTubeChannel($request, $account);
        $this->authorize('manageAccounts', $request->user()->currentWorkspace);

        $playlistId = $request->validated('playlist_id');
        $meta = $account->meta ?? [];

        if (filled($playlistId)) {
            $meta[YouTubePlaylist::DEFAULT_KEY] = $playlistId;
        } else {
            unset($meta[YouTubePlaylist::DEFAULT_KEY]);
        }

        $account->forceFill(['meta' => $meta])->save();

        return response()->json(['default_playlist_id' => YouTubePlaylist::defaultFor($account)]);
    }

    private function ensureYouTubeChannel(Request $request, SocialAccount $account): void
    {
        abort_unless(
            $account->workspace_id === $request->user()->current_workspace_id && $account->platform === Platform::YouTube,
            Response::HTTP_NOT_FOUND,
        );
    }
}
