<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';

import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { YouTubePlaylist } from '@/types';

import { update } from '@/routes/app/channels/youtube-default-playlist';
import { index as playlistsIndex } from '@/routes/app/youtube/playlists';

/** The Select value for "no default playlist": Reka's Select takes no empty string. */
const NO_PLAYLIST = '__none__';

const props = defineProps<{
    channelId: string;
    defaultPlaylistId: string | null;
}>();

const playlists = ref<YouTubePlaylist[]>([]);
const loadFailed = ref(false);
const current = ref<string | null>(props.defaultPlaylistId);

const listHttp = useHttp<
    Record<string, never>,
    { playlists: YouTubePlaylist[] }
>({});
const saveHttp = useHttp<
    Record<string, unknown>,
    { default_playlist_id: string | null }
>({});

onMounted(async () => {
    try {
        const response = await listHttp.get(
            playlistsIndex.url(props.channelId),
        );
        playlists.value = response?.playlists ?? [];
    } catch {
        loadFailed.value = true;
    }
});

const save = async (next: string | null): Promise<void> => {
    const previous = current.value;
    current.value = next;

    try {
        const response = await saveHttp
            .transform(() => ({ playlist_id: next }))
            .put(update.url(props.channelId));
        current.value = response?.default_playlist_id ?? null;
    } catch {
        current.value = previous;
        toast.error(
            trans('channels.settings_page.youtube_playlist_save_failed'),
        );
    }
};

const selected = computed({
    get: () => current.value ?? NO_PLAYLIST,
    set: (value: string) => {
        void save(value === NO_PLAYLIST ? null : value);
    },
});

const selectedTitle = computed(
    () =>
        playlists.value.find((playlist) => playlist.id === current.value)
            ?.title ??
        current.value ??
        '',
);
</script>

<template>
    <section
        class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
        data-testid="channel-youtube-playlist"
    >
        <div class="min-w-0">
            <h2 class="text-base leading-5 font-emphasis text-foreground">
                {{ $t('channels.settings_page.youtube_playlist_title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ $t('channels.settings_page.youtube_playlist_description') }}
            </p>
            <p
                v-if="loadFailed"
                class="text-sm text-destructive"
                data-testid="channel-youtube-playlist-error"
            >
                {{ $t('channels.settings_page.youtube_playlists_failed') }}
            </p>
        </div>
        <div class="w-full min-w-0 shrink-0 md:w-64">
            <Select v-model="selected">
                <SelectTrigger
                    class="w-full"
                    data-testid="channel-youtube-playlist-trigger"
                    :aria-label="
                        $t('channels.settings_page.youtube_playlist_title')
                    "
                >
                    <SelectValue>{{
                        selected === NO_PLAYLIST
                            ? $t('posts.form.youtube.playlist_none')
                            : selectedTitle
                    }}</SelectValue>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        :value="NO_PLAYLIST"
                        data-testid="channel-youtube-playlist-none"
                        >{{
                            $t('posts.form.youtube.playlist_none')
                        }}</SelectItem
                    >
                    <SelectItem
                        v-for="playlist in playlists"
                        :key="playlist.id"
                        :value="playlist.id"
                        :data-testid="`channel-youtube-playlist-${playlist.id}`"
                        >{{ playlist.title }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </div>
    </section>
</template>
