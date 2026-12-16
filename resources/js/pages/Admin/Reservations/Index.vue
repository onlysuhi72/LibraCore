<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { CheckCheck, Clock } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { show as showBorrower } from '@/routes/admin/borrowers';
import {
    approve as approveReservation,
    index as reservationsIndex,
    pickup as pickupReservation,
    reject as rejectReservation,
} from '@/routes/admin/reservations';
import type { Paginator, Reservation } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Reservations', href: reservationsIndex() },
        ],
    },
});

const props = defineProps<{
    reservations: Paginator<Reservation>;
    status: string;
    counts: { pending: number; ready: number; history: number };
}>();

usePoll(5_000, { only: ['reservations', 'counts'] });

const processing = ref(false);

function changeStatus(status: string): void {
    router.get(reservationsIndex.url(), { status }, { preserveState: true });
}

function post(url: string): void {
    processing.value = true;
    router.post(
        url,
        {},
        { preserveScroll: true, onFinish: () => (processing.value = false) },
    );
}
</script>

<template>
    <Head title="Reservations" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Reservations"
            description="Manage the waiting queue and notify borrowers when books become available."
        />

        <Card>
            <CardHeader
                class="flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle>Reservation queue</CardTitle>
                    <CardDescription>
                        {{ counts.pending }} queued · {{ counts.ready }} ready
                        for pickup
                    </CardDescription>
                </div>
                <div class="flex rounded-lg bg-muted p-1">
                    <button
                        class="rounded-md px-3 py-1.5 text-sm transition-colors"
                        :class="
                            status === 'active'
                                ? 'bg-card text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="changeStatus('active')"
                    >
                        Active ({{ counts.pending + counts.ready }})
                    </button>
                    <button
                        class="rounded-md px-3 py-1.5 text-sm transition-colors"
                        :class="
                            status === 'history'
                                ? 'bg-card text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="changeStatus('history')"
                    >
                        History ({{ counts.history }})
                    </button>
                </div>
            </CardHeader>

            <CardContent>
                <EmptyState
                    v-if="reservations.data.length === 0"
                    title="No reservations"
                    description="Borrower reservations will appear here."
                    :icon="Clock"
                />

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-sm">
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Borrower</th>
                                <th class="pb-2 font-medium">Book</th>
                                <th class="pb-2 text-center font-medium">
                                    Queue
                                </th>
                                <th class="pb-2 font-medium">Requested</th>
                                <th class="pb-2 font-medium">Expires</th>
                                <th class="pb-2 font-medium">Status</th>
                                <th class="pb-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="reservation in reservations.data"
                                :key="reservation.id"
                            >
                                <td class="py-3">
                                    <Link
                                        v-if="reservation.user"
                                        :href="
                                            showBorrower(reservation.user.id)
                                        "
                                        class="font-medium hover:underline"
                                    >
                                        {{ reservation.user.name }}
                                    </Link>
                                    <p class="text-xs text-muted-foreground">
                                        {{ reservation.user?.membership_code }}
                                    </p>
                                </td>
                                <td class="max-w-[220px] py-3">
                                    <p class="truncate font-medium">
                                        {{ reservation.book?.title }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        {{ reservation.book?.author }}
                                    </p>
                                </td>
                                <td class="py-3 text-center">
                                    {{ reservation.position ?? '—' }}
                                </td>
                                <td class="py-3 text-xs text-muted-foreground">
                                    {{ formatDate(reservation.requested_at) }}
                                </td>
                                <td class="py-3 text-xs text-muted-foreground">
                                    {{ formatDate(reservation.expires_at) }}
                                </td>
                                <td class="py-3">
                                    <StatusBadge
                                        :status="reservation.status"
                                        :label="reservation.status_label"
                                    />
                                </td>
                                <td class="py-3">
                                    <div class="flex justify-end gap-1">
                                        <template
                                            v-if="
                                                ['pending', 'ready'].includes(
                                                    reservation.status,
                                                )
                                            "
                                        >
                                            <Button
                                                v-if="
                                                    reservation.status ===
                                                    'pending'
                                                "
                                                size="sm"
                                                :disabled="processing"
                                                @click="
                                                    post(
                                                        approveReservation.url(
                                                            reservation.id,
                                                        ),
                                                    )
                                                "
                                            >
                                                Mark ready
                                            </Button>
                                            <Button
                                                v-if="
                                                    reservation.status ===
                                                    'ready'
                                                "
                                                size="sm"
                                                :disabled="processing"
                                                @click="
                                                    post(
                                                        pickupReservation.url(
                                                            reservation.id,
                                                        ),
                                                    )
                                                "
                                            >
                                                <CheckCheck class="size-4" />
                                                Picked up
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                :disabled="processing"
                                                @click="
                                                    post(
                                                        rejectReservation.url(
                                                            reservation.id,
                                                        ),
                                                    )
                                                "
                                            >
                                                Reject
                                            </Button>
                                        </template>
                                        <span
                                            v-else
                                            class="text-xs text-muted-foreground"
                                            >—</span
                                        >
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    v-if="reservations.data.length > 0"
                    :paginator="reservations"
                    class="mt-4"
                />
            </CardContent>
        </Card>
    </div>
</template>
