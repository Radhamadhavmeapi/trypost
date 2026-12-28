<?php

declare(strict_types=1);

namespace App\Mcp\Tools\SocialAccount;

use App\Actions\SocialAccount\ListYouTubePlaylists;
use App\Enums\SocialAccount\Platform;
use App\Exceptions\TokenExpiredException;
use App\Mcp\Concerns\AuthorizesMcpTool;
use App\Models\SocialAccount;
use App\Models\Workspace;
use App\Support\Social\YouTubePlaylist;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-youtube-playlists-tool')]
#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('List the own playlists of a connected YouTube channel, with its default playlist (default_playlist_id, or null). Use a returned playlist id as meta.playlist_id (destinations[].meta.playlist_id in create-posts-tool) when creating or updating a YouTube post: the video is added to that playlist after the upload. Omit meta.playlist_id to use the default playlist, or send "none" for no playlist.')]
class ListYouTubePlaylistsTool extends Tool
{
    use AuthorizesMcpTool;

    public function handle(Request $request): Response|ResponseFactory
    {
        $workspace = $this->authorizeCurrentWorkspace($request, 'createPost');

        if (! $workspace instanceof Workspace) {
            return $workspace;
        }

        $validated = $request->validate(['account_id' => ['required', 'string', 'uuid']]);

        $account = SocialAccount::where('workspace_id', $workspace->id)
            ->find(data_get($validated, 'account_id'));

        if (! $account) {
            return Response::error('Social account not found.');
        }

        if ($denied = $this->denyUnlessCan($request, 'view', $account, 'Social account not found.')) {
            return $denied;
        }

        if ($account->platform !== Platform::YouTube) {
            return Response::error('This tool only works with YouTube social accounts.');
        }

        try {
            return Response::structured([
                ...ListYouTubePlaylists::cached($account),
                'default_playlist_id' => YouTubePlaylist::defaultFor($account),
            ]);
        } catch (TokenExpiredException $e) {
            return Response::error($e->getMessage());
        } catch (GoogleServiceException|ConnectionException) {
            return Response::error('YouTube did not return the playlists of this channel. Try again later.');
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->required()->description('The UUID of the connected YouTube social account.'),
        ];
    }
}
