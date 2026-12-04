<script setup lang="ts">
// AiWazz Publish: brand panel beside login and register, in place of
// TryPost's customer reviews and G2 badge (those are not ours to show). A
// small illustration of a week of scheduled posts; decorative only.
import AppLogo from '@/components/app/AppLogo.vue';

const posts = [
    // Our real channels: Instagram, Facebook and YouTube.
    { network: 'instagram', day: 'Mon', time: '09:00', width: 'w-4/5' },
    { network: 'facebook', day: 'Tue', time: '13:00', width: 'w-3/5' },
    { network: 'youtube', day: 'Wed', time: '16:30', width: 'w-2/3' },
    { network: 'instagram', day: 'Thu', time: '11:00', width: 'w-1/2' },
    { network: 'facebook', day: 'Fri', time: '19:00', width: 'w-3/4' },
];
</script>

<template>
    <div
        class="relative flex h-full flex-col items-center justify-center gap-10 overflow-hidden rounded-[20px] border border-border bg-card px-12 py-14 text-center xl:px-16"
        data-testid="auth-brand-panel"
    >
        <AppLogo class="motion-auth-reveal text-[30px]" />

        <h2
            class="motion-auth-reveal max-w-md font-heading text-[clamp(26px,2.6vw,38px)] leading-[1.15] font-semibold tracking-[-0.02em] text-balance text-foreground"
        >
            Plan, schedule and publish your social posts
        </h2>

        <div
            class="motion-auth-fade flex w-full max-w-sm flex-col gap-2.5 rounded-2xl border border-border bg-canvas p-4 text-start shadow-xs"
            aria-hidden="true"
        >
            <div
                v-for="post in posts"
                :key="post.day"
                class="flex items-center gap-3 rounded-xl border border-border bg-card px-3 py-2.5"
            >
                <img
                    :src="`/images/accounts/${post.network}.png`"
                    alt=""
                    class="size-7 shrink-0 rounded-full"
                />
                <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                    <span
                        :class="[
                            'h-2 rounded-full bg-border-strong',
                            post.width,
                        ]"
                    />
                    <span class="h-2 w-2/5 rounded-full bg-border" />
                </div>
                <span
                    class="shrink-0 rounded-md bg-primary-subtle px-2 py-1 text-xs font-medium text-primary-text tabular-nums"
                    >{{ post.day }} {{ post.time }}</span
                >
            </div>
        </div>
    </div>
</template>
