<script setup lang="ts">
import { Head, Link, usePage, usePoll } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BookMarked,
    BookOpen,
    CalendarClock,
    Clock,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import BookRecommendations from '@/components/library/BookRecommendations.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import StatCard from '@/components/library/StatCard.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as borrowingsIndex } from '@/routes/borrowings';
import { index as catalogIndex } from '@/routes/catalog';
import { index as finesIndex } from '@/routes/fines';
import { index as reservationsIndex } from '@/routes/reservations';
import type {
    Activity,
    Book,
    Borrowing,
    Fine,
    Reservation,
    User,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

usePoll(5_000, {
    only: [
        'stats',
        'currentBorrowings',
        'pendingRequests',
        'upcomingDue',
        'overdue',
        'fines',
        'reservations',
        'recentActivities',
        'recommendations',
        'recommendationsArePopular',
    ],
});

defineProps<{
    stats: {
        current_loans: number;
        pending_requests: number;
        overdue: number;
        outstanding_fines: number;
        reservations: number;
    };
    currentBorrowings: Borrowing[];
    pendingRequests: Borrowing[];
    upcomingDue: Borrowing[];
    overdue: Borrowing[];
    fines: Fine[];
    reservations: Reservation[];
    recentActivities: Activity[];
    recommendations: Book[];
    recommendationsArePopular: boolean;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            :title="`Welcome back, ${user.name.split(' ')[0]}`"
            description="Here is what is happening with your library account."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="catalogIndex()">Browse the catalog</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="Current loans"
                :value="stats.current_loans"
                description="Books in your possession"
                :icon="BookMarked"
                tone="tan"
            />
            <StatCard
                title="Upcoming due"
                :value="upcomingDue.length"
                description="Due within the next 7 days"
                :icon="CalendarClock"
                tone="cream"
            />
            <StatCard
                title="Overdue"
                :value="stats.overdue"
                description="Please return as soon as possible"
                :icon="AlertTriangle"
                tone="dark"
            />
            <StatCard
                title="Outstanding fines"
                :value="formatCurrency(stats.outstanding_fines)"
                :description="stats.reservations + ' active reservation(s)'"
                :icon="Wallet"
                tone="sage"
            />
        </div>

        <BookRecommendations
            :books="recommendations"
            :popular="recommendationsArePopular"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <Card class="xl:col-span-2">
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Currently borrowed</CardTitle>
                        <CardDescription
                            >Your active loans and due dates.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="borrowingsIndex()">View all</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="currentBorrowings.length === 0"
                        title="No books borrowed"
                        description="Browse the catalog and request a book to get started."
                    >
                        <template #action>
                            <Button size="sm" as-child>
                                <Link :href="catalogIndex()">Browse books</Link>
                            </Button>
                        </template>
                    </EmptyState>
                    <ul v-else class="space-y-3">
                        <li
                            v-for="loan in currentBorrowings"
                            :key="loan.id"
                            class="flex items-center gap-3 rounded-lg border bg-muted/40 p-3"
                        >
                            <BookCover
                                :src="loan.book.cover_url"
                                :title="loan.book.title"
                                class="h-16 w-11"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{ loan.book.title }}
                                </p>
                                <p
                                    class="truncate text-sm text-muted-foreground"
                                >
                                    {{ loan.book.author }}
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Due {{ formatDate(loan.due_date) }}
                                    <span v-if="loan.renewal_requested">
                                        · renewal pending</span
                                    >
                                </p>
                            </div>
                            <StatusBadge
                                :status="
                                    loan.is_overdue ? 'overdue' : loan.status
                                "
                                :label="
                                    loan.is_overdue
                                        ? `${loan.days_late} day${loan.days_late === 1 ? '' : 's'} late`
                                        : loan.status_label
                                "
                            />
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <div class="flex flex-col gap-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Pending requests</CardTitle>
                        <CardDescription
                            >Awaiting librarian approval.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="pendingRequests.length === 0"
                            title="Nothing pending"
                            description="Borrowing requests you submit will appear here."
                        />
                        <ul v-else class="divide-y">
                            <li
                                v-for="request in pendingRequests"
                                :key="request.id"
                                class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">
                                        {{ request.book?.title }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ formatDate(request.requested_at) }}
                                    </p>
                                </div>
                                <StatusBadge status="pending" label="Pending" />
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex-row items-center justify-between">
                        <div>
                            <CardTitle>Fines</CardTitle>
                            <CardDescription
                                >Outstanding and recent fines.</CardDescription
                            >
                        </div>
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="finesIndex()">Details</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-semibold tracking-tight">
                            {{ formatCurrency(stats.outstanding_fines) }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Total unpaid balance
                        </p>
                        <ul v-if="fines.length" class="mt-4 space-y-2">
                            <li
                                v-for="fine in fines"
                                :key="fine.id"
                                class="flex items-center justify-between gap-2 text-sm"
                            >
                                <span class="truncate text-muted-foreground">
                                    {{
                                        fine.transaction?.book?.title ??
                                        'Late return'
                                    }}
                                </span>
                                <span class="shrink-0 font-medium">{{
                                    formatCurrency(fine.amount)
                                }}</span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Reservations</CardTitle>
                        <CardDescription
                            >Your place in the queue.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="reservationsIndex()">Manage</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="reservations.length === 0"
                        title="No reservations"
                        description="Reserve a book that is currently unavailable."
                    />
                    <ul v-else class="divide-y">
                        <li
                            v-for="reservation in reservations"
                            :key="reservation.id"
                            class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ reservation.book?.title }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    <template
                                        v-if="reservation.status === 'ready'"
                                    >
                                        Ready for pickup
                                    </template>
                                    <template v-else>
                                        Queue position
                                        {{ reservation.position ?? '—' }}
                                    </template>
                                </p>
                            </div>
                            <StatusBadge
                                :status="reservation.status"
                                :label="reservation.status_label"
                            />
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Recent activity</CardTitle>
                    <CardDescription
                        >Your latest borrowing activity.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="recentActivities.length === 0"
                        title="No activity yet"
                        description="Actions on your account will appear here."
                    />
                    <ul v-else class="space-y-3">
                        <li
                            v-for="activity in recentActivities"
                            :key="activity.id"
                            class="flex gap-3"
                        >
                            <span
                                class="mt-1.5 size-2 shrink-0 rounded-full bg-[#90A9B7]"
                            />
                            <div class="min-w-0">
                                <p class="text-sm leading-snug">
                                    {{ activity.description }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{ formatDateTime(activity.created_at) }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <p
            v-if="overdue.length"
            class="flex items-center gap-2 rounded-lg border border-[#C46A56]/40 bg-[#C46A56]/10 px-3 py-2 text-sm"
        >
            <Clock class="size-4 text-[#C46A56]" />
            You have {{ overdue.length }} overdue book(s). Please return them to
            avoid additional fines.
        </p>

        <p
            v-else
            class="flex items-center gap-1.5 text-xs text-muted-foreground"
        >
            <BookOpen class="size-3.5" />
            Need a book that is unavailable? Reserve it and we will notify you
            when it is ready.
        </p>
    </div>
</template>
