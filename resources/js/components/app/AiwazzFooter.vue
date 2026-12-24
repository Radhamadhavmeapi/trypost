<script setup lang="ts">
// AiWazz Publish footer: legal pages and the AGPL-3.0 §13 source link (this
// fork stays public). Plain English on purpose: the legal pages and the
// "Powered by" notice are English-only.
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';

const props = defineProps<{ class?: string; showNetworks?: boolean }>();

const SOURCE_URL = 'https://github.com/Radhamadhavmeapi/trypost';

const page = usePage<SharedData>();
const links = computed(() =>
    [
        { key: 'privacy', label: 'Privacy', href: page.props.legal?.privacy },
        { key: 'terms', label: 'Terms', href: page.props.legal?.terms },
        {
            key: 'data-deletion',
            label: 'Data deletion',
            href: page.props.legal?.dataDeletion,
        },
    ].filter((link) => Boolean(link.href)),
);
</script>

<template>
    <footer
        :class="
            cn(
                'flex max-w-full min-w-0 flex-col gap-1 overflow-hidden text-xs leading-5 [overflow-wrap:anywhere] text-subtle-foreground [&_a]:underline-offset-4 [&_a]:transition-control [&_a]:hover:text-foreground [&_a]:hover:underline',
                props.class,
            )
        "
        data-testid="aiwazz-footer"
    >
        <nav class="flex flex-wrap gap-x-3 gap-y-1" aria-label="Legal">
            <a
                v-for="link in links"
                :key="link.key"
                :href="link.href"
                target="_blank"
                rel="noopener noreferrer"
                :data-testid="`aiwazz-footer-${link.key}`"
                >{{ link.label }}</a
            >
        </nav>
        <p
            v-if="showNetworks"
            class="m-0"
            data-testid="aiwazz-footer-networks"
        >
            Publishes to Facebook, Instagram and YouTube
        </p>
        <p class="m-0">
            <span>Powered by open-source TryPost</span>
            <span class="whitespace-nowrap">
                ·
                <a
                    :href="SOURCE_URL"
                    target="_blank"
                    rel="noopener noreferrer"
                    data-testid="aiwazz-footer-source"
                    >Source code</a
                ></span
            >
        </p>
    </footer>
</template>
