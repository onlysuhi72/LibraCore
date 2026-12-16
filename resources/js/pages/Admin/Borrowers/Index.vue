<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { Search, UserCheck, UserX, Users } from '@lucide/vue';
import { reactive, ref } from 'vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatCard from '@/components/library/StatCard.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDebouncedSearch } from '@/composables/useDebouncedSearch';
import { formatCurrency } from '@/lib/format';
import { dashboard } from '@/routes';
import {
    index as borrowersIndex,
    show as showBorrower,
} from '@/routes/admin/borrowers';
import type { BorrowerSummary, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Borrowers', href: borrowersIndex() },
        ],
    },
});

const props = defineProps<{
    borrowers: Paginator<BorrowerSummary>;
    filters: { search: string; status: string | null };
    counts: { total: number; active: number; inactive: number };
}>();

usePoll(5_000, { only: ['borrowers', 'counts'] });

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
});

const appliedStatus = ref(filters.status);

function searchBorrowers(): void {
    router.get(
        borrowersIndex.url(),
        {
            search: filters.search || undefined,
            status:
                appliedStatus.value === 'all' ? undefined : appliedStatus.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const cancelDebouncedSearch = useDebouncedSearch(
    () => filters.search,
    searchBorrowers,
);

function applyFilters(): void {
    cancelDebouncedSearch();
    appliedStatus.value = filters.status;

    router.get(
        borrowersIndex.url(),
        {
            search: filters.search || undefined,
            status: filters.status === 'all' ? undefined : filters.status,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <Head title="Borrowers" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Borrowers"
            description="Manage library member accounts and monitor activity."
        />

        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard
                title="Total borrowers"
                :value="counts.total"
                :icon="Users"
                tone="tan"
            />
            <StatCard
                title="Active accounts"
                :value="counts.active"
                :icon="UserCheck"
                tone="sage"
            />
            <StatCard
                title="Inactive accounts"
                :value="counts.inactive"
                :icon="UserX"
                tone="dark"
            />
        </div>

        <Card>
            <CardHeader class="border-b">
                <CardTitle class="text-base">Search borrowers</CardTitle>
            </CardHeader>
            <CardContent class="pt-4">
                <form
                    class="grid gap-3 md:grid-cols-[1fr_180px_auto]"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative">
                        <Search
                            class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="filters.search"
                            class="pl-9"
                            placeholder="Search name, email, or membership ID…"
                        />
                    </div>

                    <Select v-model="filters.status">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="All statuses" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All statuses</SelectItem>
                            <SelectItem value="active">Active</SelectItem>
                            <SelectItem value="inactive">Inactive</SelectItem>
                        </SelectContent>
                    </Select>

                    <Button type="submit">Apply</Button>
                </form>
            </CardContent>
        </Card>

        <EmptyState
            v-if="borrowers.data.length === 0"
            title="No borrowers found"
            description="Borrower accounts appear here once members register."
            :icon="Users"
        />

        <template v-else>
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-sm">
                        <thead
                            class="bg-muted/50 text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3 font-medium">Borrower</th>
                                <th class="px-4 py-3 font-medium">
                                    Membership
                                </th>
                                <th class="px-4 py-3 text-center font-medium">
                                    Active loans
                                </th>
                                <th class="px-4 py-3 text-center font-medium">
                                    Total loans
                                </th>
                                <th class="px-4 py-3 text-right font-medium">
                                    Unpaid fines
                                </th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="borrower in borrowers.data"
                                :key="borrower.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-medium">
                                        {{ borrower.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ borrower.email }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ borrower.membership_code ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ borrower.active_loans_count ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ borrower.total_loans_count ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span
                                        :class="
                                            Number(borrower.unpaid_total ?? 0) >
                                            0
                                                ? 'font-medium text-[#B4533F]'
                                                : 'text-muted-foreground'
                                        "
                                    >
                                        {{
                                            formatCurrency(
                                                borrower.unpaid_total,
                                            )
                                        }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <StatusBadge
                                        :status="
                                            borrower.is_active
                                                ? 'active'
                                                : 'inactive'
                                        "
                                        :label="
                                            borrower.is_active
                                                ? 'Active'
                                                : 'Inactive'
                                        "
                                    />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Button variant="ghost" size="sm" as-child>
                                        <Link :href="showBorrower(borrower.id)"
                                            >View</Link
                                        >
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :paginator="borrowers" />
        </template>
    </div>
</template>
