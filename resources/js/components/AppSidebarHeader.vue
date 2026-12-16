<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { index as notifications } from '@/routes/notifications';
import type { BreadcrumbItem, User } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user as User | undefined);
const unread = computed(() => Number(page.props.notificationsUnread ?? 0));
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-border/60 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div class="flex shrink-0 items-center gap-3">
            <ThemeToggle />
            <span
                v-if="user"
                class="hidden rounded-full bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground sm:inline-flex"
            >
                {{ user.role === 'admin' ? 'Administrator' : 'Borrower' }}
            </span>
            <Link
                :href="notifications()"
                class="relative inline-flex size-9 items-center justify-center rounded-md transition-colors hover:bg-accent"
                aria-label="Notifications"
            >
                <Bell class="size-4" />
                <span
                    v-if="unread > 0"
                    class="absolute -top-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full bg-[#C46A56] text-[10px] font-semibold text-white"
                >
                    {{ unread > 9 ? '9+' : unread }}
                </span>
            </Link>
        </div>
    </header>
</template>
