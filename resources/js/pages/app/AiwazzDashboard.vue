<script setup lang="ts">
// AiWazz Publish: home dashboard. Read-only overview; every action opens an
// existing upstream flow (composer, connect dialog, calendar, channel page).
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconCalendarEvent,
    IconCalendarTime,
    IconCircleCheck,
    IconClockHour4,
    IconFileText,
    IconPlug,
    IconPlus,
} from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';

import ChannelAvatar from '@/components/app/ChannelAvatar.vue';
import TransSlots from '@/components/app/TransSlots.vue';
import { Button } from '@/components/ui/button';
import { useConnectChannelDialog } from '@/composables/app/useConnectChannelDialog';
import { openPostComposer } from '@/composables/app/useGlobalPostComposer';
import { useWorkspaceAbilities } from '@/composables/app/useWorkspaceAbilities';
import { getPlatformLabel } from '@/composables/usePlatformLogo';
import AppLayout from '@/layouts/AppLayout.vue';
import { channelName, type SidebarChannel } from '@/types/app/channel';

import { index as postsIndex } from '@/routes/app/posts';

type Point = { date: string; count: number };
type PostSummary = {
    id: string;
    status: string;
    excerpt: string;
    at: string | null;
    platform: string | null;
    channel: string | null;
    avatar: string | null;
};

const props = defineProps<{
    stats: {
        scheduled: number;
        published: number;
        drafts: number;
        failed: number;
        pendingApproval: number;
    };
    series: { published: Point[]; failed: Point[]; scheduled: Point[] };
    upcoming: PostSummary[];
    recent: PostSummary[];
}>();

const page = usePage();
const firstName = computed(
    () =>
        (page.props.auth.user as { first_name?: string; name: string })
            .first_name || (page.props.auth.user as { name: string }).name,
);
const channels = computed(
    () => (page.props.channels as SidebarChannel[] | undefined) ?? [],
);
const lostChannels = computed(() =>
    channels.value.filter(
        (channel) => channel.status && channel.status !== 'connected',
    ),
);

const { canCreatePost, canManageAccounts } = useWorkspaceAbilities();
const { open: openConnectDialog } = useConnectChannelDialog();

const greetingKey = computed(() => {
    const hour = new Date().getHours();

    return hour < 12
        ? 'aiwazz.morning'
        : hour < 17
          ? 'aiwazz.afternoon'
          : 'aiwazz.evening';
});

const kpis = computed(() => [
    {
        key: 'scheduled',
        label: trans('aiwazz.kpi_scheduled'),
        value: props.stats.scheduled,
        hint: trans('aiwazz.next_14_days'),
        points: props.series.scheduled,
        icon: IconCalendarTime,
        tone: 'text-primary-text bg-primary-subtle',
        stroke: 'var(--primary-text)',
    },
    {
        key: 'published',
        label: trans('aiwazz.kpi_published'),
        value: props.stats.published,
        hint: trans('aiwazz.last_30_days'),
        points: props.series.published,
        icon: IconCircleCheck,
        tone: 'text-success-text bg-success-subtle',
        stroke: 'var(--success)',
    },
    {
        key: 'drafts',
        label: trans('aiwazz.kpi_drafts'),
        value: props.stats.drafts,
        hint: null,
        points: null,
        icon: IconFileText,
        tone: 'text-muted-foreground bg-muted',
        stroke: null,
    },
    {
        key: 'failed',
        label: trans('aiwazz.kpi_failed'),
        value: props.stats.failed,
        hint: trans('aiwazz.last_14_days'),
        points: props.series.failed,
        icon: IconAlertTriangle,
        tone: 'text-destructive bg-destructive/10',
        stroke: 'var(--destructive)',
    },
]);

/** SVG polyline points for a sparkline, 0..100 by 0..32. */
const sparkline = (points: Point[]): string => {
    const max = Math.max(1, ...points.map((point) => point.count));
    const step = points.length > 1 ? 100 / (points.length - 1) : 100;

    return points
        .map(
            (point, index) =>
                `${(index * step).toFixed(2)},${(30 - (point.count / max) * 28).toFixed(2)}`,
        )
        .join(' ');
};

const chartMax = computed(() =>
    Math.max(1, ...props.series.published.map((point) => point.count)),
);

const dateFormat = computed(
    () =>
        new Intl.DateTimeFormat(page.props.locale as string, {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
            hour: 'numeric',
            minute: '2-digit',
        }),
);
const dayFormat = computed(
    () =>
        new Intl.DateTimeFormat(page.props.locale as string, {
            day: 'numeric',
            month: 'short',
        }),
);
const formatAt = (at: string | null): string =>
    at ? dateFormat.value.format(new Date(at)) : '';
const formatDay = (date: string): string =>
    dayFormat.value.format(new Date(`${date}T12:00:00`));

const statusTone = (status: string): string =>
    ({
        scheduled: 'bg-primary-subtle text-primary-text',
        pending_approval: 'bg-warning/10 text-warning',
        published: 'bg-success-subtle text-success-text',
        failed: 'bg-destructive/10 text-destructive',
    })[status] ?? 'bg-muted text-muted-foreground';
</script>

<template>
    <AppLayout>
        <Head :title="$t('aiwazz.nav')" />
        <div
            class="flex flex-col gap-6 px-4 pt-6 pb-10 md:px-8"
            data-testid="aiwazz-dashboard"
        >
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <p
                        class="text-xs font-semibold tracking-wide text-subtle-foreground uppercase"
                    >
                        {{ $t('aiwazz.eyebrow') }}
                    </p>
                    <h1
                        class="mt-1 font-heading text-2xl font-semibold tracking-tight text-foreground md:text-[28px]"
                        data-testid="aiwazz-dashboard-greeting"
                    >
                        <TransSlots :message="$t(greetingKey)">
                            <template #name>
                                <span class="brand-gradient-text">{{
                                    firstName
                                }}</span>
                            </template>
                        </TransSlots>
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ $t('aiwazz.subtitle') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="canManageAccounts"
                        variant="outline"
                        data-testid="aiwazz-dashboard-connect"
                        @click="openConnectDialog()"
                    >
                        <IconPlug class="size-4" />
                        {{ $t('aiwazz.connect_channel') }}
                    </Button>
                    <Button
                        v-if="canCreatePost"
                        class="brand-gradient text-white hover:brightness-110"
                        data-testid="aiwazz-dashboard-new-post"
                        @click="openPostComposer()"
                    >
                        <IconPlus class="size-4" />
                        {{ $t('aiwazz.new_post') }}
                    </Button>
                </div>
            </header>

            <div
                v-if="lostChannels.length || stats.pendingApproval"
                class="flex flex-col gap-2"
            >
                <div
                    v-if="lostChannels.length"
                    class="flex flex-wrap items-center gap-3 rounded-xl border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground"
                    data-testid="aiwazz-dashboard-reconnect"
                >
                    <IconAlertTriangle class="size-4 shrink-0" />
                    <span class="flex-1">{{
                        $t('aiwazz.banner_reconnect', {
                            count: String(lostChannels.length),
                        })
                    }}</span>
                    <Button
                        v-if="canManageAccounts"
                        size="sm"
                        variant="outline"
                        @click="openConnectDialog()"
                        >{{ $t('aiwazz.reconnect') }}</Button
                    >
                </div>
                <div
                    v-if="stats.pendingApproval"
                    class="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-muted/50 px-4 py-3 text-sm text-foreground"
                >
                    <IconClockHour4 class="size-4 shrink-0" />
                    <span class="flex-1">{{
                        $t('aiwazz.banner_approval', {
                            count: String(stats.pendingApproval),
                        })
                    }}</span>
                    <Button size="sm" variant="outline" as-child>
                        <Link :href="postsIndex.url()">{{
                            $t('aiwazz.review')
                        }}</Link>
                    </Button>
                </div>
            </div>

            <section
                class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4"
                data-testid="aiwazz-dashboard-kpis"
            >
                <article
                    v-for="kpi in kpis"
                    :key="kpi.key"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-xs"
                    :data-testid="`aiwazz-kpi-${kpi.key}`"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-sm font-medium text-muted-foreground"
                            >{{ kpi.label }}</span
                        >
                        <span
                            class="flex size-8 items-center justify-center rounded-lg"
                            :class="kpi.tone"
                        >
                            <component :is="kpi.icon" class="size-4" />
                        </span>
                    </div>
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p
                                class="font-heading text-[28px] leading-none font-semibold text-foreground tabular-nums"
                                data-testid="aiwazz-kpi-value"
                            >
                                {{ kpi.value }}
                            </p>
                            <p
                                v-if="kpi.hint"
                                class="mt-1.5 text-xs text-subtle-foreground"
                            >
                                {{ kpi.hint }}
                            </p>
                        </div>
                        <svg
                            v-if="kpi.points && kpi.stroke"
                            viewBox="0 0 100 32"
                            preserveAspectRatio="none"
                            class="h-9 w-14 shrink-0 overflow-visible sm:w-24"
                            aria-hidden="true"
                        >
                            <polyline
                                :points="sparkline(kpi.points)"
                                fill="none"
                                :stroke="kpi.stroke"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                vector-effect="non-scaling-stroke"
                            />
                        </svg>
                    </div>
                </article>
            </section>

            <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <article
                    class="flex flex-col gap-4 rounded-xl border border-border bg-card p-5 shadow-xs xl:col-span-2"
                    data-testid="aiwazz-dashboard-chart"
                >
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 class="text-base font-semibold text-foreground">
                            {{ $t('aiwazz.chart_title') }}
                        </h2>
                        <span class="text-xs text-subtle-foreground">{{
                            $t('aiwazz.last_30_days')
                        }}</span>
                    </div>
                    <div
                        class="flex h-44 items-end gap-[3px]"
                        role="img"
                        :aria-label="`${$t('aiwazz.chart_title')}: ${stats.published}`"
                    >
                        <div
                            v-for="point in series.published"
                            :key="point.date"
                            class="group relative flex h-full flex-1 items-end"
                            :title="`${formatDay(point.date)}: ${point.count}`"
                        >
                            <div
                                class="w-full rounded-t-[3px] transition-[filter]"
                                :class="
                                    point.count
                                        ? 'brand-gradient group-hover:brightness-110'
                                        : 'bg-muted'
                                "
                                :style="{
                                    height: `${Math.max(point.count ? 6 : 2, (point.count / chartMax) * 100)}%`,
                                }"
                            />
                        </div>
                    </div>
                    <div
                        class="flex justify-between text-[11px] text-subtle-foreground"
                    >
                        <span>{{ formatDay(series.published[0].date) }}</span>
                        <span>{{
                            formatDay(
                                series.published[series.published.length - 1]
                                    .date,
                            )
                        }}</span>
                    </div>
                </article>

                <article
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-5 shadow-xs"
                    data-testid="aiwazz-dashboard-channels"
                >
                    <h2 class="text-base font-semibold text-foreground">
                        {{ $t('aiwazz.channels') }}
                    </h2>
                    <p
                        v-if="!channels.length"
                        class="text-sm text-muted-foreground"
                    >
                        {{ $t('aiwazz.channels_empty') }}
                    </p>
                    <ul v-else class="flex flex-col gap-1">
                        <li
                            v-for="channel in channels.slice(0, 7)"
                            :key="channel.id"
                            class="flex items-center gap-3 rounded-lg px-1 py-1.5"
                        >
                            <ChannelAvatar
                                :platform="channel.platform"
                                :name="channelName(channel)"
                                :src="channel.avatar_url"
                                :status="channel.status"
                                :size="28"
                                ring="card"
                            />
                            <span class="grid min-w-0 flex-1">
                                <span
                                    class="truncate text-sm font-medium text-foreground"
                                    >{{ channel.display_label }}</span
                                >
                                <span
                                    class="truncate text-xs"
                                    :class="
                                        channel.status &&
                                        channel.status !== 'connected'
                                            ? 'text-warning'
                                            : 'text-subtle-foreground'
                                    "
                                    >{{ getPlatformLabel(channel.platform) }} ·
                                    {{
                                        channel.status &&
                                        channel.status !== 'connected'
                                            ? $t('aiwazz.needs_reconnect')
                                            : $t('aiwazz.scheduled_count', {
                                                  count: String(
                                                      channel.scheduled_posts_count,
                                                  ),
                                              })
                                    }}</span
                                >
                            </span>
                        </li>
                    </ul>
                </article>
            </section>

            <section class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <article
                    v-for="list in [
                        {
                            key: 'upcoming',
                            title: $t('aiwazz.upcoming'),
                            items: upcoming,
                            empty: $t('aiwazz.upcoming_empty'),
                            hint: $t('aiwazz.upcoming_empty_hint'),
                        },
                        {
                            key: 'recent',
                            title: $t('aiwazz.recent'),
                            items: recent,
                            empty: $t('aiwazz.recent_empty'),
                            hint: null,
                        },
                    ]"
                    :key="list.key"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-5 shadow-xs"
                    :data-testid="`aiwazz-dashboard-${list.key}`"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-foreground">
                            {{ list.title }}
                        </h2>
                        <Link
                            :href="postsIndex.url()"
                            class="flex items-center gap-1 text-sm font-medium text-primary-text hover:underline"
                        >
                            <IconCalendarEvent class="size-4" />
                            {{ $t('aiwazz.open_calendar') }}
                        </Link>
                    </div>
                    <div
                        v-if="!list.items.length"
                        class="flex flex-col items-center gap-1 rounded-lg border border-dashed border-border px-4 py-8 text-center"
                    >
                        <p class="text-sm font-medium text-foreground">
                            {{ list.empty }}
                        </p>
                        <p
                            v-if="list.hint"
                            class="max-w-xs text-xs text-muted-foreground"
                        >
                            {{ list.hint }}
                        </p>
                    </div>
                    <ul v-else class="flex flex-col divide-y divide-border">
                        <li
                            v-for="post in list.items"
                            :key="post.id"
                            class="flex items-start gap-3 py-2.5"
                        >
                            <ChannelAvatar
                                :platform="post.platform ?? ''"
                                :name="
                                    post.channel ??
                                    getPlatformLabel(post.platform ?? '')
                                "
                                :src="post.avatar"
                                :size="32"
                                ring="card"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-2 text-sm text-foreground">
                                    {{ post.excerpt || '—' }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-xs text-subtle-foreground"
                                >
                                    {{
                                        [
                                            post.channel,
                                            getPlatformLabel(
                                                post.platform ?? '',
                                            ),
                                            formatAt(post.at),
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')
                                    }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium"
                                :class="statusTone(post.status)"
                                >{{ $t(`posts.status.${post.status}`) }}</span
                            >
                        </li>
                    </ul>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
