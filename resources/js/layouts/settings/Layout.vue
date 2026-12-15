<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ShieldCheck, UserRound } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: editProfile(),
        icon: UserRound,
    },
    {
        title: 'Security',
        href: editSecurity(),
        icon: ShieldCheck,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="mx-auto flex w-full flex-col gap-6 p-4 lg:max-w-6xl lg:p-6">
        <header class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Settings</h1>
            <p class="text-sm text-muted-foreground">
                Manage your profile and account security.
            </p>
        </header>

        <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
            <aside class="h-fit rounded-xl border bg-card p-2 shadow-sm">
                <nav
                    class="grid grid-cols-2 gap-2 lg:grid-cols-1"
                    aria-label="Settings"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'h-auto w-full justify-start rounded-lg px-3 py-3',
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-muted text-foreground'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                        as-child
                    >
                        <Link
                            :href="item.href"
                            class="flex w-full items-center gap-3"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0"
                            />
                            <span>{{ item.title }}</span>
                        </Link>
                    </Button>
                </nav>
            </aside>

            <div class="min-w-0">
                <section class="max-w-3xl space-y-6">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
