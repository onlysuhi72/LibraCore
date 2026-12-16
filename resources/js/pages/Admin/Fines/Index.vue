<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { Printer, Wallet } from '@lucide/vue';
import { reactive, ref } from 'vue';
import ConfirmDialog from '@/components/library/ConfirmDialog.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatCard from '@/components/library/StatCard.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/composables/useDebouncedSearch';
import { formatCurrency, formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { show as showBorrower } from '@/routes/admin/borrowers';
import {
    index as finesIndex,
    pay as payFine,
    receipt as fineReceipt,
    waive as waiveFine,
} from '@/routes/admin/fines';
import type { Fine, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Fines', href: finesIndex() },
        ],
    },
});

const props = defineProps<{
    fines: Paginator<Fine>;
    status: string;
    filters: { search: string };
    summary: { unpaid_total: number; paid_total: number; unpaid_count: number };
}>();

usePoll(5_000, { only: ['fines', 'summary'] });

const search = reactive({ value: props.filters.search ?? '' });
const processing = ref(false);
const payTarget = ref<Fine | null>(null);
const waiveTarget = ref<Fine | null>(null);

const tabs = [
    { key: 'unpaid', label: 'Unpaid' },
    { key: 'paid', label: 'Paid' },
    { key: 'waived', label: 'Waived' },
];

function searchFines(): void {
    router.get(
        finesIndex.url(),
        { status: props.status, search: search.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const cancelDebouncedSearch = useDebouncedSearch(
    () => search.value,
    searchFines,
);

function changeTab(status: string): void {
    cancelDebouncedSearch();
    router.get(
        finesIndex.url(),
        { status, search: search.value || undefined },
        { preserveState: true, preserveScroll: true },
    );
}

function applySearch(): void {
    cancelDebouncedSearch();
    router.get(
        finesIndex.url(),
        { status: props.status, search: search.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function post(url: string): void {
    processing.value = true;
    router.post(
        url,
        {},
        { preserveScroll: true, onFinish: () => (processing.value = false) },
    );
}

function confirmPay(): void {
    if (!payTarget.value) {
        return;
    }

    processing.value = true;
    router.post(
        payFine.url(payTarget.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                payTarget.value = null;
            },
        },
    );
}

function confirmWaive(): void {
    if (!waiveTarget.value) {
        return;
    }

    processing.value = true;
    router.post(
        waiveFine.url(waiveTarget.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                waiveTarget.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Fines" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Fines & payments"
            description="Review overdue charges and record payments."
        />

        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard
                title="Outstanding"
                :value="formatCurrency(summary.unpaid_total)"
                :description="`${summary.unpaid_count} unpaid fine(s)`"
                :icon="Wallet"
                tone="cream"
            />
            <StatCard
                title="Collected"
                :value="formatCurrency(summary.paid_total)"
                description="Recorded payments"
                :icon="Wallet"
                tone="sage"
            />
            <StatCard
                title="Policy"
                value="Daily"
                description="Fines are calculated from due date and return date"
                :icon="Wallet"
                tone="tan"
            />
        </div>

        <Card>
            <CardHeader
                class="flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex w-fit rounded-lg bg-muted p-1">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        class="rounded-md px-3 py-1.5 text-sm transition-colors"
                        :class="
                            status === tab.key
                                ? 'bg-card text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="changeTab(tab.key)"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <form class="w-full sm:max-w-xs" @submit.prevent="applySearch">
                    <Input
                        v-model="search.value"
                        placeholder="Search borrower…"
                    />
                </form>
            </CardHeader>

            <CardContent>
                <EmptyState
                    v-if="fines.data.length === 0"
                    title="No fines"
                    description="No fines match this view."
                    :icon="Wallet"
                />
                <div v-else class="overflow-x-auto">
                    <table
                        class="w-full min-w-[1180px] table-fixed text-sm [&_td]:px-4 [&_td:first-child]:pl-0 [&_td:last-child]:pr-0 [&_td:nth-child(4)]:pr-8 [&_td:nth-child(6)]:pl-8 [&_th]:px-4 [&_th:first-child]:pl-0 [&_th:last-child]:pr-0 [&_th:nth-child(4)]:pr-8 [&_th:nth-child(6)]:pl-8"
                    >
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Borrower</th>
                                <th class="pb-2 font-medium">Book</th>
                                <th class="pb-2 font-medium">Days late</th>
                                <th
                                    class="w-[140px] pb-2 text-right font-medium"
                                >
                                    Amount
                                </th>
                                <th class="pb-2 font-medium">Assessed</th>
                                <th class="w-[120px] pb-2 font-medium">
                                    Status
                                </th>
                                <th class="pb-2 font-medium">Paid</th>
                                <th
                                    class="w-[240px] pb-2 text-right font-medium"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="fine in fines.data" :key="fine.id">
                                <td class="py-3">
                                    <Link
                                        v-if="fine.user"
                                        :href="showBorrower(fine.user.id)"
                                        class="font-medium hover:underline"
                                    >
                                        {{ fine.user.name }}
                                    </Link>
                                    <p class="text-xs text-muted-foreground">
                                        {{ fine.user?.membership_code }}
                                    </p>
                                </td>
                                <td class="max-w-[220px] py-3">
                                    <p class="truncate">
                                        {{
                                            fine.transaction?.book?.title ?? '—'
                                        }}
                                    </p>
                                </td>
                                <td class="py-3">
                                    {{ fine.days_late }}
                                </td>
                                <td
                                    class="w-[140px] py-3 text-right font-medium whitespace-nowrap"
                                >
                                    {{ formatCurrency(fine.amount) }}
                                </td>
                                <td class="py-3 text-xs text-muted-foreground">
                                    {{ formatDate(fine.assessed_at) }}
                                </td>
                                <td class="w-[120px] py-3">
                                    <StatusBadge
                                        :status="fine.status"
                                        :label="fine.status"
                                    />
                                </td>
                                <td class="py-3 text-xs text-muted-foreground">
                                    {{
                                        fine.paid_at
                                            ? formatDate(fine.paid_at)
                                            : '—'
                                    }}
                                </td>
                                <td class="py-3">
                                    <div class="flex justify-end gap-1">
                                        <template
                                            v-if="fine.status === 'unpaid'"
                                        >
                                            <Button
                                                size="sm"
                                                @click="payTarget = fine"
                                            >
                                                Record payment
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                @click="waiveTarget = fine"
                                            >
                                                Waive
                                            </Button>
                                        </template>
                                        <template
                                            v-else-if="fine.status === 'paid'"
                                        >
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                as-child
                                            >
                                                <Link
                                                    :href="fineReceipt(fine.id)"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <Printer class="size-3.5" />
                                                    Print receipt
                                                </Link>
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
                    v-if="fines.data.length > 0"
                    :paginator="fines"
                    class="mt-4"
                />
            </CardContent>
        </Card>
    </div>

    <ConfirmDialog
        :model-value="payTarget !== null"
        title="Record payment"
        :description="`Record a payment of ${formatCurrency(payTarget?.amount)} for ${payTarget?.user?.name ?? 'this borrower'}?`"
        confirm-label="Record payment"
        :destructive="false"
        :processing="processing"
        @update:model-value="payTarget = null"
        @confirm="confirmPay"
    />

    <ConfirmDialog
        :model-value="waiveTarget !== null"
        title="Waive this fine?"
        :description="`The fine of ${formatCurrency(waiveTarget?.amount)} for ${waiveTarget?.user?.name ?? 'this borrower'} will be waived.`"
        confirm-label="Waive fine"
        :processing="processing"
        @update:model-value="waiveTarget = null"
        @confirm="confirmWaive"
    />
</template>
