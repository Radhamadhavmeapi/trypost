<?php

declare(strict_types=1);

namespace App\Http\Requests\App\YouTube;

use App\Support\Social\YouTubePlaylist;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateYouTubeDefaultPlaylistRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'playlist_id' => ['present', 'nullable', 'string', 'regex:'.YouTubePlaylist::ID_PATTERN, 'not_in:'.YouTubePlaylist::NONE],
        ];
    }
}
