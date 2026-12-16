<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BookCopy,
    BookOpen,
    ClipboardList,
    Clock,
    LibraryBig,
    Users,
    Wallet,
} from '@lucide/vue';
import BarChart from '@/components/library/BarChart.vue';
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
import { formatDate, formatDateTime, formatNumber } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as borrowingsIndex } from '@/routes/admin/borrowings';
import type { Activity, Borrowing, ChartPoint } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

usePoll(5_000, {
    only: [
        'stats',
        'chart',
        'pendingRequests',
        'overdueLoans',
        'recentActivities',
        'notificationsUnread',
    ],
});

defineProps<{
    stats: {
        total_books: number;
        total_copies: number;
        available_copies: number;
        borrowed_copies: number;
        total_borrowers: number;
        pending_requests: number;
        overdue_books: number;
        active_loans: number;
    };
    chart: ChartPoint[];
    recentActivities: Activity[];
    pendingRequests: Borrowing[];
    overdueLoans: Borrowing[];
}>();
</script>

<template>
    <Head title="Admin dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Library overview"
            description="Monitor circulation, requests, and the health of the collection."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="borrowingsIndex()">Review requests</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="Registered books"
                :value="formatNumber(stats.total_books)"
                description="Unique titles in the catalog"
                :icon="BookOpen"
                tone="tan"
            />
            <StatCard
                title="Physical copies"
                :value="formatNumber(stats.total_copies)"
                :description="`${stats.available_copies} available · ${stats.borrowed_copies} on loan`"
                :icon="BookCopy"
                tone="blue"
            />
            <StatCard
                title="Registered borrowers"
                :value="formatNumber(stats.total_borrowers)"
                description="Active library members"
                :icon="Users"
                tone="sage"
            />
            <StatCard
                title="Pending requests"
                :value="formatNumber(stats.pending_requests)"
                description="Awaiting approval"
                :icon="ClipboardList"
                tone="cream"
            />
            <StatCard
                title="Overdue books"
                :value="formatNumber(stats.overdue_books)"
                description="Past their due date"
                :icon="AlertTriangle"
                tone="dark"
            />
            <StatCard
                title="Active loans"
                :value="formatNumber(stats.active_loans)"
                description="Currently borrowed"
                :icon="LibraryBig"
                tone="tan"
            />
            <StatCard
                title="Available copies"
                :value="formatNumber(stats.available_copies)"
                description="Ready to borrow"
                :icon="BookCopy"
                tone="sage"
            />
            <StatCard
                title="On loan"
                :value="formatNumber(stats.borrowed_copies)"
                description="With borrowers"
                :icon="Wallet"
                tone="blue"
            />
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <Card class="xl:col-span-2">
                <CardHeader>
                    <CardTitle>Borrowing statistics</CardTitle>
                    <CardDescription>
                        Books borrowed and returned over the last six months.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <BarChart :data="chart" />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Recent activity</CardTitle>
                    <CardDescription
                        >Latest actions across the library.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="recentActivities.length === 0"
                        title="No activity yet"
                        description="Library actions will appear here."
                    />
                    <ul v-else class="space-y-4">
                        <li
                            v-for="activity in recentActivities"
                            :key="activity.id"
                            class="flex gap-3"
                        >
                            <span
                                class="mt-1.5 size-2 shrink-0 rounded-full bg-[#D4AA7D]"
                            />
                            <div class="min-w-0">
                                <p class="text-sm leading-snug">
                                    {{ activity.description }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{ activity.user?.name ?? 'System' }} ·
                                    {{ formatDateTime(activity.created_at) }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Pending requests</CardTitle>
                        <CardDescription
                            >Borrowing requests awaiting
                            review.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="
                                borrowingsIndex({ query: { tab: 'pending' } })
                            "
                            >View all</Link
                        >
                    </Button>
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="pendingRequests.length === 0"
                        title="No pending requests"
                        description="New borrowing requests will show up here."
                    />
                    <ul v-else class="divide-y">
                        <li
                            v-for="request in pendingRequests"
                            :key="request.id"
                            class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ request.book?.title }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ request.user?.name }} ·
                                    {{ formatDate(request.requested_at) }}
                                </p>
                            </div>
                            <StatusBadge
                                :status="request.status"
                                :label="request.status_label"
                            />
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Overdue books</CardTitle>
                        <CardDescription
                            >Loans that need follow-up.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="
                                borrowingsIndex({ query: { tab: 'overdue' } })
                            "
                            >View all</Link
                        >
                    </Button>
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="overdueLoans.length === 0"
                        title="Everything is on time"
                        description="No overdue loans at the moment."
                    />
                    <ul v-else class="divide-y">
                        <li
                            v-for="loan in overdueLoans"
                            :key="loan.id"
                            class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ loan.book?.title }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ loan.user?.name }} · due
                                    {{ formatDate(loan.due_date) }}
                                </p>
                            </div>
                            <StatusBadge
                                :status="
                                    loan.is_overdue ? 'overdue' : loan.status
                                "
                                :label="`${loan.days_late} day${loan.days_late === 1 ? '' : 's'} late`"
                            />
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
            <Clock class="size-3.5" />
            Overdue status is refreshed automatically each day.
        </p>
    </div>
</template>
