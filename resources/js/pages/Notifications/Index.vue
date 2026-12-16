<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import {
    index as notificationsIndex,
    read as markRead,
    readAll,
} from '@/routes/notifications';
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

usePoll(5_000, {
    only: ['notifications', 'unreadCount', 'notificationsUnread'],
});

function markAllRead(): void {
    router.post(readAll.url(), {}, { preserveScroll: true });
}

function openNotification(notification: AppNotification): void {
    const url = notification.data.url;

    if (notification.read_at) {
        if (url) {
            router.visit(url);
        }

        return;
    }

    router.patch(
        markRead.url(notification.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                if (url) {
                    router.visit(url);
                }
            },
        },
    );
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

        <Card v-else class="gap-0 overflow-hidden py-0">
            <CardContent class="divide-y p-0">
                <div
                    v-for="notification in notifications.data"
                    :key="notification.id"
                    class="flex cursor-pointer items-center gap-3 px-4 py-2.5 transition-colors hover:bg-muted/50"
                    @click="openNotification(notification)"
                >
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-full"
                        :class="
                            notification.read_at
                                ? 'bg-muted text-muted-foreground'
                                : 'bg-[#D4AA7D]/25 text-[#8a6234] dark:text-[#D4AA7D]'
                        "
                    >
                        <Bell class="size-3.5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-medium">
                                {{ notification.data.title }}
                            </p>
                            <span
                                v-if="!notification.read_at"
                                class="rounded-full bg-[#C46A56] px-1.5 py-0.5 text-[10px] font-medium text-white"
                            >
                                New
                            </span>
                        </div>
                        <p class="line-clamp-2 text-xs text-muted-foreground">
                            {{ notification.data.message }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            {{ formatDateTime(notification.created_at) }}
                        </p>
                    </div>
                    <Button
                        v-if="notification.data.url"
                        variant="ghost"
                        size="sm"
                        class="h-7 shrink-0 px-2 text-xs"
                        @click.stop="openNotification(notification)"
                    >
                        View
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
