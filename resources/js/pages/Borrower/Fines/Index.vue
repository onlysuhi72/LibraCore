<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { Printer, Wallet } from '@lucide/vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatCard from '@/components/library/StatCard.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatCurrency, formatDate } from '@/lib/format';
import { index as finesIndex, receipt as fineReceipt } from '@/routes/fines';
import type { Fine, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My fines', href: finesIndex() }],
    },
});

defineProps<{
    fines: Paginator<Fine>;
    summary: { unpaid_total: number; paid_total: number };
}>();

usePoll(5_000, { only: ['fines', 'summary'] });
</script>

<template>
    <Head title="My fines" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Fines & payments"
            description="Review overdue charges and your payment history."
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <StatCard
                title="Outstanding balance"
                :value="formatCurrency(summary.unpaid_total)"
                description="Please settle before borrowing again"
                :icon="Wallet"
                tone="cream"
            />
            <StatCard
                title="Total paid"
                :value="formatCurrency(summary.paid_total)"
                description="Recorded payments"
                :icon="Wallet"
                tone="sage"
            />
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Fine history</CardTitle>
            </CardHeader>
            <CardContent>
                <EmptyState
                    v-if="fines.data.length === 0"
                    title="No fines"
                    description="You have no fines on record. Keep returning books on time!"
                    :icon="Wallet"
                >
                    <template #action>
                        <Link
                            :href="finesIndex()"
                            class="text-sm underline underline-offset-4"
                        >
                            Refresh
                        </Link>
                    </template>
                </EmptyState>

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm">
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Book</th>
                                <th class="pb-2 font-medium">Assessed</th>
                                <th class="pb-2 text-center font-medium">
                                    Days late
                                </th>
                                <th class="pb-2 text-right font-medium">
                                    Amount
                                </th>
                                <th class="pb-2 font-medium">Status</th>
                                <th class="pb-2 font-medium">Paid</th>
                                <th class="pb-2 text-right font-medium">
                                    Receipt
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="fine in fines.data" :key="fine.id">
                                <td class="py-2.5">
                                    {{ fine.transaction?.book?.title ?? '—' }}
                                </td>
                                <td
                                    class="py-2.5 text-xs text-muted-foreground"
                                >
                                    {{ formatDate(fine.assessed_at) }}
                                </td>
                                <td class="py-2.5 text-center">
                                    {{ fine.days_late }}
                                </td>
                                <td class="py-2.5 text-right font-medium">
                                    {{ formatCurrency(fine.amount) }}
                                </td>
                                <td class="py-2.5">
                                    <StatusBadge
                                        :status="fine.status"
                                        :label="fine.status"
                                    />
                                </td>
                                <td
                                    class="py-2.5 text-xs text-muted-foreground"
                                >
                                    {{ formatDate(fine.paid_at) }}
                                </td>
                                <td class="py-2.5 text-right">
                                    <Button
                                        v-if="fine.status === 'paid'"
                                        variant="outline"
                                        size="sm"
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
                                    <span v-else class="text-muted-foreground"
                                        >—</span
                                    >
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
</template>
