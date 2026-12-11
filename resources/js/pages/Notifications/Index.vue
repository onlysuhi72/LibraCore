<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import { index as notificationsIndex, readAll } from '@/routes/notifications';
import type { AppNotification, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notifications', href: notificationsIndex() }],
    },
});

defineProps<{
    notifications: Paginator<AppNotification>;
    unreadCount: number;
}>();

function markAllRead(): void {
    router.post(readAll.url(), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Notifications" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Notifications"
            description="Updates about requests, due dates, reservations, and returns."
        >
            <template #actions>
                <Button
                    v-if="unreadCount > 0"
                    variant="outline"
                    @click="markAllRead"
                >
                    <CheckCheck class="size-4" />
                    Mark all as read
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="notifications.data.length === 0"
            title="No notifications"
            description="You will be notified when something happens with your account."
            :icon="Bell"
        />

        <Card v-else>
            <CardContent class="divide-y pt-6">
                <div
                    v-for="notification in notifications.data"
                    :key="notification.id"
                    class="flex gap-3 py-4 first:pt-0 last:pb-0"
                >
                    <div
                        class="mt-1 flex size-9 shrink-0 items-center justify-center rounded-full"
                        :class="
                            notification.read_at
                                ? 'bg-muted text-muted-foreground'
                                : 'bg-[#D4AA7D]/25 text-[#8a6234] dark:text-[#D4AA7D]'
                        "
                    >
                        <Bell class="size-4" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium">
                                {{ notification.data.title }}
                            </p>
                            <span
                                v-if="!notification.read_at"
                                class="rounded-full bg-[#C46A56] px-1.5 py-0.5 text-[10px] font-medium text-white"
                            >
                                New
                            </span>
                        </div>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            {{ notification.data.message }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ formatDateTime(notification.created_at) }}
                        </p>
                    </div>
                    <Button
                        v-if="notification.data.url"
                        variant="ghost"
                        size="sm"
                        class="shrink-0"
                        as-child
                    >
                        <Link :href="notification.data.url">View</Link>
                    </Button>
                </div>
            </CardContent>
        </Card>

        <Pagination
            v-if="notifications.data.length > 0"
            :paginator="notifications"
        />
    </div>
</template>
