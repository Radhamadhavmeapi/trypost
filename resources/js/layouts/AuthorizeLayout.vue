<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import AiwazzFooter from '@/components/app/AiwazzFooter.vue';
import AppLogo from '@/components/app/AppLogo.vue';
import ImpersonationBanner from '@/components/app/ImpersonationBanner.vue';
import { filled } from '@/lib/helpers';

defineProps<{
    title: string;
    description?: string;
    pageTitle?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-canvas">
        <Head v-if="pageTitle" :title="pageTitle" />
        <ImpersonationBanner />
        <div
            class="flex flex-1 flex-col items-center justify-center p-6 md:p-10"
        >
            <div class="w-full max-w-md space-y-8">
                <div class="flex flex-col items-center gap-4 text-center">
                    <AppLogo class="text-[26px]" />
                    <div class="space-y-2">
                        <h1
                            class="text-xl font-semibold tracking-tight text-foreground"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="filled(description)"
                            class="text-sm text-muted-foreground"
                        >
                            {{ description }}
                        </p>
                    </div>
                </div>

                <div
                    class="relative space-y-6 overflow-hidden rounded-2xl border border-border bg-card p-6 shadow-sm before:absolute before:inset-x-0 before:top-0 before:h-1 before:bg-(image:--brand-gradient) md:p-8"
                >
                    <slot />
                </div>
                <AiwazzFooter class="items-center text-center" />
            </div>
        </div>
    </div>
</template>
