<script setup lang="ts">
// AiWazz Publish top bar (desktop): sidebar toggle, breadcrumb (workspace ›
// section), search that opens the existing ⌘K command palette, theme toggle
// and the account menu. Every label reuses an existing, translated string.
import { usePage } from '@inertiajs/vue3';
import { IconChevronRight, IconSearch } from '@tabler/icons-vue';
import { trans } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import ThemeToggle from '@/components/app/ThemeToggle.vue';
import WorkspaceMenuContent from '@/components/app/WorkspaceMenuContent.vue';
import WorkspaceUpgradeDialog from '@/components/app/workspaces/WorkspaceUpgradeDialog.vue';
import { Avatar } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useCommandPalette } from '@/composables/app/useCommandPalette';
import { useWorkspaceAbilities } from '@/composables/app/useWorkspaceAbilities';
import { useWorkspaceLimit } from '@/composables/app/useWorkspaceLimit';
import type { User } from '@/types';

interface Workspace {
    id: string;
    name: string;
    logo_url: string | null;
}

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const currentWorkspace = computed<Workspace | null>(
    () => page.props.auth.currentWorkspace as Workspace | null,
);
const workspaces = computed<Workspace[]>(
    () => page.props.auth.workspaces as Workspace[],
);

/** The sidebar section the current page belongs to, by URL prefix. */
const SECTIONS: [string, string][] = [
    ['/dashboard', 'aiwazz.nav'],
    ['/create', 'sidebar.create'],
    ['/schedule', 'sidebar.groups.posts'],
    ['/posts', 'sidebar.groups.posts'],
    ['/insights', 'channels.insights'],
    ['/repurposes', 'sidebar.repurposes'],
    ['/settings', 'sidebar.settings'],
];

const section = computed((): string | null => {
    const path = page.url.split('?')[0];
    const match = SECTIONS.find(([prefix]) => path.startsWith(prefix));

    return match ? trans(match[1]) : null;
});

const { open: openCommandPalette } = useCommandPalette();
const isMac =
    typeof navigator !== 'undefined' &&
    /Mac|iPhone|iPad/.test(navigator.platform);

const { canCreateWorkspace } = useWorkspaceAbilities();
const { createOrUpgrade } = useWorkspaceLimit(() => workspaces.value.length);
const isMenuOpen = ref(false);
const workspaceUpgradeDialogOpen = ref(false);
</script>

<template>
    <header
        class="flex h-14 shrink-0 items-center gap-3 ps-3 pe-4 max-md:hidden"
        data-testid="app-top-bar"
    >
        <SidebarTrigger
            class="size-8 text-muted-foreground hover:text-foreground"
            data-testid="app-top-bar-sidebar-toggle"
        />
        <span class="h-5 w-px bg-border" aria-hidden="true" />
        <nav
            class="flex min-w-0 items-center gap-1.5 text-sm"
            aria-label="Breadcrumb"
            data-testid="app-top-bar-breadcrumb"
        >
            <span class="truncate text-muted-foreground">{{
                currentWorkspace?.name ?? ''
            }}</span>
            <template v-if="section">
                <IconChevronRight
                    class="size-3.5 shrink-0 text-subtle-foreground"
                    aria-hidden="true"
                />
                <span class="truncate font-medium text-foreground">{{
                    section
                }}</span>
            </template>
        </nav>

        <button
            type="button"
            class="ms-auto flex h-9 w-full max-w-sm min-w-0 cursor-pointer items-center gap-2 rounded-lg border border-border bg-card px-3 text-sm text-subtle-foreground shadow-xs transition-control hover:border-border-strong hover:text-muted-foreground focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring"
            :aria-label="$t('command_palette.title')"
            data-testid="app-top-bar-search"
            @click="openCommandPalette"
        >
            <IconSearch class="size-4 shrink-0" aria-hidden="true" />
            <span class="truncate">{{
                $t('command_palette.placeholder')
            }}</span>
            <kbd
                class="ms-auto rounded-md border border-border bg-muted px-1.5 py-0.5 font-sans text-[11px] font-medium text-muted-foreground"
                >{{ isMac ? '⌘' : 'Ctrl' }} K</kbd
            >
        </button>

        <ThemeToggle />

        <DropdownMenu v-model:open="isMenuOpen">
            <DropdownMenuTrigger as-child>
                <button
                    type="button"
                    class="cursor-pointer rounded-full outline-hidden focus-visible:ring-2 focus-visible:ring-ring"
                    :aria-label="user.name"
                    data-testid="app-top-bar-account"
                >
                    <Avatar
                        :src="user.photo_url"
                        :name="user.name"
                        class="size-8 rounded-full"
                        fallback-class="bg-primary-subtle text-primary-text text-xs font-medium"
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent class="w-64" align="end" :side-offset="6">
                <WorkspaceMenuContent
                    :user="user"
                    :current-workspace="currentWorkspace"
                    :workspaces="workspaces"
                    :can-create-workspace="canCreateWorkspace"
                    @create-workspace="
                        createOrUpgrade(
                            () => (workspaceUpgradeDialogOpen = true),
                        )
                    "
                    @close="isMenuOpen = false"
                />
            </DropdownMenuContent>
        </DropdownMenu>
        <WorkspaceUpgradeDialog v-model:open="workspaceUpgradeDialogOpen" />
    </header>
</template>
