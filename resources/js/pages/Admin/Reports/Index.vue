<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpen,
    Download,
    Printer,
    Users,
    Wallet,
} from '@lucide/vue';
import PageHeader from '@/components/library/PageHeader.vue';
import StatCard from '@/components/library/StatCard.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatCurrency, formatDate, formatNumber } from '@/lib/format';
import { dashboard } from '@/routes';
import {
    exportMethod as exportReport,
    index as reportsIndex,
} from '@/routes/admin/reports';
import type { BorrowerSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Reports', href: reportsIndex() },
        ],
    },
});

defineProps<{
    summary: {
        titles: number;
        copies: number;
        available: number;
        borrowed: number;
        borrowers: number;
        transactions: number;
        returned: number;
        overdue: number;
        fines_collected: number;
        fines_outstanding: number;
    };
    inventory: {
        category: string;
        titles: number;
        copies: number;
        available: number;
    }[];
    mostBorrowed: {
        id: number;
        title: string;
        author: string;
        borrow_count: number;
    }[];
    overdue: {
        id: number;
        borrower: string;
        membership_code: string | null;
        book: string;
        due_date: string;
        days_late: number;
    }[];
    borrowerActivity: (BorrowerSummary & {
        total_loans: number;
        active_loans: number;
        overdue_loans: number;
    })[];
}>();

usePoll(30_000, {
    only: [
        'summary',
        'inventory',
        'mostBorrowed',
        'overdue',
        'borrowerActivity',
    ],
});

function printReport(): void {
    window.print();
}
</script>

<template>
    <Head title="Reports" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Reports"
            description="Inventory, circulation, and borrower insights. Export as CSV or print to PDF."
        >
            <template #actions>
                <Button variant="outline" @click="printReport">
                    <Printer class="size-4" />
                    Print / PDF
                </Button>
                <Button as-child>
                    <a
                        :href="
                            exportReport.url({ query: { type: 'inventory' } })
                        "
                        download
                    >
                        <Download class="size-4" />
                        Export CSV
                    </a>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="Catalog titles"
                :value="formatNumber(summary.titles)"
                :description="`${summary.copies} physical copies`"
                :icon="BookOpen"
                tone="tan"
            />
            <StatCard
                title="Borrowers"
                :value="formatNumber(summary.borrowers)"
                :description="`${summary.transactions} total transactions`"
                :icon="Users"
                tone="sage"
            />
            <StatCard
                title="Circulation"
                :value="formatNumber(summary.borrowed)"
                :description="`${summary.returned} returned · ${summary.overdue} overdue`"
                :icon="BarChart3"
                tone="blue"
            />
            <StatCard
                title="Fines collected"
                :value="formatCurrency(summary.fines_collected)"
                :description="`${formatCurrency(summary.fines_outstanding)} outstanding`"
                :icon="Wallet"
                tone="cream"
            />
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Inventory by category</CardTitle>
                        <CardDescription
                            >Titles and copies per collection.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <a
                            :href="
                                exportReport.url({
                                    query: { type: 'inventory' },
                                })
                            "
                            download
                        >
                            <Download class="size-3.5" />
                            CSV
                        </a>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead
                                class="text-left text-xs text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="pb-2 font-medium">Category</th>
                                    <th class="pb-2 text-center font-medium">
                                        Titles
                                    </th>
                                    <th class="pb-2 text-center font-medium">
                                        Copies
                                    </th>
                                    <th class="pb-2 text-center font-medium">
                                        Available
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr
                                    v-for="row in inventory"
                                    :key="row.category"
                                >
                                    <td class="py-2.5 font-medium">
                                        {{ row.category }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        {{ row.titles }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        {{ row.copies }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        {{ row.available }}
                                    </td>
                                </tr>
                                <tr v-if="inventory.length === 0">
                                    <td
                                        colspan="4"
                                        class="py-6 text-center text-sm text-muted-foreground"
                                    >
                                        No inventory data yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Most borrowed books</CardTitle>
                        <CardDescription
                            >Top titles by total loans.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <a
                            :href="
                                exportReport.url({ query: { type: 'popular' } })
                            "
                            download
                        >
                            <Download class="size-3.5" />
                            CSV
                        </a>
                    </Button>
                </CardHeader>
                <CardContent>
                    <ul class="divide-y">
                        <li
                            v-for="book in mostBorrowed"
                            :key="book.id"
                            class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ book.title }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ book.author }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full bg-secondary px-2 py-0.5 text-xs font-medium"
                            >
                                {{ book.borrow_count }} loans
                            </span>
                        </li>
                        <li
                            v-if="mostBorrowed.length === 0"
                            class="py-6 text-center text-sm text-muted-foreground"
                        >
                            No borrowing data yet.
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Overdue books</CardTitle>
                        <CardDescription
                            >Loans past their due date.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <a
                            :href="
                                exportReport.url({ query: { type: 'overdue' } })
                            "
                            download
                        >
                            <Download class="size-3.5" />
                            CSV
                        </a>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[460px] text-sm">
                            <thead
                                class="text-left text-xs text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="pb-2 font-medium">Borrower</th>
                                    <th class="pb-2 font-medium">Book</th>
                                    <th class="pb-2 font-medium">Due</th>
                                    <th class="pb-2 text-center font-medium">
                                        Days late
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="row in overdue" :key="row.id">
                                    <td class="py-2.5">{{ row.borrower }}</td>
                                    <td class="max-w-[200px] truncate py-2.5">
                                        {{ row.book }}
                                    </td>
                                    <td
                                        class="py-2.5 text-xs text-muted-foreground"
                                    >
                                        {{ formatDate(row.due_date) }}
                                    </td>
                                    <td
                                        class="py-2.5 text-center font-medium text-[#B4533F]"
                                    >
                                        {{ row.days_late }}
                                    </td>
                                </tr>
                                <tr v-if="overdue.length === 0">
                                    <td
                                        colspan="4"
                                        class="py-6 text-center text-sm text-muted-foreground"
                                    >
                                        No overdue loans.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex-row items-center justify-between">
                    <div>
                        <CardTitle>Borrower activity</CardTitle>
                        <CardDescription
                            >Most active library members.</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <a
                            :href="
                                exportReport.url({
                                    query: { type: 'borrowers' },
                                })
                            "
                            download
                        >
                            <Download class="size-3.5" />
                            CSV
                        </a>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[460px] text-sm">
                            <thead
                                class="text-left text-xs text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="pb-2 font-medium">Borrower</th>
                                    <th class="pb-2 text-center font-medium">
                                        Active
                                    </th>
                                    <th class="pb-2 text-center font-medium">
                                        Overdue
                                    </th>
                                    <th class="pb-2 text-center font-medium">
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr
                                    v-for="borrower in borrowerActivity"
                                    :key="borrower.id"
                                >
                                    <td class="py-2.5">
                                        <p class="font-medium">
                                            {{ borrower.name }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ borrower.membership_code }}
                                        </p>
                                    </td>
                                    <td class="py-2.5 text-center">
                                        {{ borrower.active_loans }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        {{ borrower.overdue_loans }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        {{ borrower.total_loans }}
                                    </td>
                                </tr>
                                <tr v-if="borrowerActivity.length === 0">
                                    <td
                                        colspan="4"
                                        class="py-6 text-center text-sm text-muted-foreground"
                                    >
                                        No borrower activity yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader class="flex-row items-center justify-between">
                <div>
                    <CardTitle>Full borrowing report</CardTitle>
                    <CardDescription
                        >Complete transaction log with dates and
                        statuses.</CardDescription
                    >
                </div>
                <Button variant="outline" size="sm" as-child>
                    <a
                        :href="
                            exportReport.url({ query: { type: 'borrowings' } })
                        "
                        download
                    >
                        <Download class="size-3.5" />
                        Export CSV
                    </a>
                </Button>
            </CardHeader>
        </Card>
    </div>
</template>
