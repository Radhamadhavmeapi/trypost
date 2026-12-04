<script setup lang="ts">
// AiWazz Publish: workspace switcher pill under the sidebar logo. Opens the
// same menu as the account block (switch, create, settings), anchored here.
import { usePage } from '@inertiajs/vue3';
import { IconSelector } from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import WorkspaceMenuContent from '@/components/app/WorkspaceMenuContent.vue';
import WorkspaceUpgradeDialog from '@/components/app/workspaces/WorkspaceUpgradeDialog.vue';
import { Avatar } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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

const { canCreateWorkspace } = useWorkspaceAbilities();
const { createOrUpgrade } = useWorkspaceLimit(() => workspaces.value.length);
const isMenuOpen = ref(false);
const workspaceUpgradeDialogOpen = ref(false);
</script>

<template>
    <div
        v-if="currentWorkspace"
        class="px-4 pt-3 group-data-[collapsible=icon]:hidden"
    >
        <DropdownMenu v-model:open="isMenuOpen">
            <DropdownMenuTrigger as-child>
                <button
                    type="button"
                    class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl border border-sidebar-border bg-sidebar px-2.5 py-2 text-start shadow-xs outline-hidden transition-control hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring data-[state=open]:bg-sidebar-accent"
                    data-testid="sidebar-workspace-pill"
                >
                    <Avatar
                        :src="currentWorkspace.logo_url"
                        :name="currentWorkspace.name"
                        class="size-7 shrink-0 rounded-lg"
                        fallback-class="bg-primary-subtle text-primary-text text-xs font-semibold"
                    />
                    <span class="grid min-w-0 flex-1">
                        <span
                            class="truncate text-[11px] leading-4 font-medium tracking-wide text-subtle-foreground uppercase"
                            >{{ $t('sidebar.workspaces') }}</span
                        >
                        <span
                            class="truncate text-sm leading-5 font-semibold text-sidebar-foreground"
                            >{{ currentWorkspace.name }}</span
                        >
                    </span>
                    <IconSelector
                        class="size-4 shrink-0 text-subtle-foreground"
                        aria-hidden="true"
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent class="w-64" align="start" :side-offset="6">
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
    </div>
</template>
