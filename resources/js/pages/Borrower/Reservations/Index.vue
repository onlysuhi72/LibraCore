<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { Clock, X } from '@lucide/vue';
import { ref } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import { index as catalogIndex } from '@/routes/catalog';
import {
    cancel as cancelReservation,
    index as reservationsIndex,
} from '@/routes/reservations';
import type { Paginator, Reservation } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My reservations', href: reservationsIndex() }],
    },
});

defineProps<{
    reservations: Paginator<Reservation>;
}>();

usePoll(5_000, { only: ['reservations'] });

const processing = ref<number | null>(null);

function cancel(reservation: Reservation): void {
    processing.value = reservation.id;
    router.post(
        cancelReservation.url(reservation.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => (processing.value = null),
        },
    );
}
</script>

<template>
    <Head title="My reservations" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="My reservations"
            description="Keep track of your place in line and pickup windows."
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="catalogIndex()">Browse books</Link>
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="reservations.data.length === 0"
            title="No reservations"
            description="Reserve a book that is currently unavailable and we will notify you when it is ready."
            :icon="Clock"
        >
            <template #action>
                <Button size="sm" as-child>
                    <Link :href="catalogIndex()">Browse books</Link>
                </Button>
            </template>
        </EmptyState>

        <div v-else class="grid gap-4 lg:grid-cols-2">
            <Card
                v-for="reservation in reservations.data"
                :key="reservation.id"
                :class="
                    reservation.status === 'ready' ? 'border-[#D2D8B3]' : ''
                "
            >
                <CardContent class="flex gap-4 pt-6">
                    <BookCover
                        :src="reservation.book?.cover_url"
                        :title="reservation.book?.title ?? 'Book'"
                        class="h-24 w-16 shrink-0"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium">
                                {{ reservation.book?.title }}
                            </p>
                            <StatusBadge
                                :status="reservation.status"
                                :label="reservation.status_label"
                            />
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ reservation.book?.author }}
                        </p>

                        <div
                            class="mt-2 space-y-0.5 text-xs text-muted-foreground"
                        >
                            <p>
                                Requested
                                {{ formatDate(reservation.requested_at) }}
                            </p>
                            <p v-if="reservation.status === 'pending'">
                                Queue position:
                                {{ reservation.position ?? '—' }}
                            </p>
                            <p v-if="reservation.status === 'ready'">
                                Ready for pickup until
                                {{ formatDate(reservation.expires_at) }}
                            </p>
                            <p v-if="reservation.ready_at">
                                Notified {{ formatDate(reservation.ready_at) }}
                            </p>
                        </div>

                        <Button
                            v-if="
                                ['pending', 'ready'].includes(
                                    reservation.status,
                                )
                            "
                            variant="outline"
                            size="sm"
                            class="mt-3"
                            :disabled="processing === reservation.id"
                            @click="cancel(reservation)"
                        >
                            <X class="size-3.5" />
                            Cancel reservation
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Pagination
            v-if="reservations.data.length > 0"
            :paginator="reservations"
        />
    </div>
</template>
