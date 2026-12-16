<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { ClipboardList, Search } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import ConfirmDialog from '@/components/library/ConfirmDialog.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import Field from '@/components/library/Field.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/composables/useDebouncedSearch';
import { formatCurrency, formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { show as showBorrower } from '@/routes/admin/borrowers';
import {
    approve as approveRequest,
    index as borrowingsIndex,
    reject as rejectRequest,
    returnMethod,
} from '@/routes/admin/borrowings';
import {
    approve as approveRenewal,
    reject as rejectRenewal,
} from '@/routes/admin/borrowings/renewal';
import type { Borrowing, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Borrowing', href: borrowingsIndex() },
        ],
    },
});

const props = defineProps<{
    transactions: Paginator<Borrowing>;
    tab: string;
    filters: { search: string };
    counts: {
        pending: number;
        active: number;
        overdue: number;
        renewals: number;
        history: number;
    };
}>();

const search = reactive({ value: props.filters.search ?? '' });
const rejectTarget = ref<Borrowing | null>(null);
const rejectReason = ref('');
const returnTarget = ref<Borrowing | null>(null);
const processing = ref(false);

usePoll(5_000, {
    only: ['transactions', 'counts', 'notificationsUnread'],
});

const tabs = computed(() => [
    { key: 'pending', label: 'Pending', count: props.counts.pending },
    { key: 'active', label: 'Borrowed', count: props.counts.active },
    { key: 'overdue', label: 'Overdue', count: props.counts.overdue },
    { key: 'renewals', label: 'Renewals', count: props.counts.renewals },
    { key: 'history', label: 'History', count: props.counts.history },
]);

function searchBorrowings(): void {
    router.get(
        borrowingsIndex.url(),
        { tab: props.tab, search: search.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const cancelDebouncedSearch = useDebouncedSearch(
    () => search.value,
    searchBorrowings,
);

function changeTab(tab: string): void {
    cancelDebouncedSearch();
    router.get(
        borrowingsIndex.url(),
        { tab, search: search.value || undefined },
        { preserveState: true },
    );
}

function applySearch(): void {
    cancelDebouncedSearch();
    router.get(
        borrowingsIndex.url(),
        { tab: props.tab, search: search.value || undefined },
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

function approve(transaction: Borrowing): void {
    post(approveRequest.url(transaction.id));
}

function openReject(transaction: Borrowing): void {
    rejectTarget.value = transaction;
    rejectReason.value = '';
}

function confirmReject(): void {
    if (!rejectTarget.value) {
        return;
    }

    processing.value = true;
    router.post(
        rejectRequest.url(rejectTarget.value.id),
        { reason: rejectReason.value || undefined },
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                rejectTarget.value = null;
            },
        },
    );
}

function confirmReturn(): void {
    if (!returnTarget.value) {
        return;
    }

    processing.value = true;
    router.post(
        returnMethod.url(returnTarget.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                returnTarget.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Borrowing requests" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Borrowing"
            description="Approve requests, process returns, and manage renewals."
        />

        <Card>
            <CardHeader
                class="flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-wrap rounded-lg bg-muted p-1">
                    <button
                        v-for="item in tabs"
                        :key="item.key"
                        class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm transition-colors"
                        :class="
                            tab === item.key
                                ? 'bg-card text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="changeTab(item.key)"
                    >
                        {{ item.label }}
                        <span
                            class="rounded-full px-1.5 text-[11px]"
                            :class="
                                tab === item.key
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-background'
                            "
                        >
                            {{ item.count }}
                        </span>
                    </button>
                </div>

                <form
                    class="relative w-full lg:max-w-xs"
                    @submit.prevent="applySearch"
                >
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search.value"
                        class="pl-9"
                        placeholder="Search borrower or book…"
                    />
                </form>
            </CardHeader>

            <CardContent>
                <EmptyState
                    v-if="transactions.data.length === 0"
                    title="Nothing here"
                    description="There are no records for this view."
                    :icon="ClipboardList"
                />

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[860px] text-sm">
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Borrower</th>
                                <th class="pb-2 font-medium">Book</th>
                                <th class="pb-2 font-medium">Copy</th>
                                <th class="pb-2 font-medium">Dates</th>
                                <th class="pb-2 font-medium">Status</th>
                                <th class="pb-2 font-medium">Fine</th>
                                <th class="pb-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="transaction in transactions.data"
                                :key="transaction.id"
                            >
                                <td class="py-3">
                                    <Link
                                        v-if="transaction.user"
                                        :href="
                                            showBorrower(transaction.user.id)
                                        "
                                        class="font-medium hover:underline"
                                    >
                                        {{ transaction.user.name }}
                                    </Link>
                                    <p class="text-xs text-muted-foreground">
                                        {{ transaction.user?.membership_code }}
                                    </p>
                                </td>
                                <td class="max-w-[200px] py-3">
                                    <p class="truncate font-medium">
                                        {{ transaction.book?.title }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        {{ transaction.book?.author }}
                                    </p>
                                </td>
                                <td class="py-3 text-xs text-muted-foreground">
                                    {{ transaction.copy?.copy_code ?? '—' }}
                                </td>
                                <td class="py-3 text-xs text-muted-foreground">
                                    <p v-if="transaction.borrowed_at">
                                        Out
                                        {{
                                            formatDate(transaction.borrowed_at)
                                        }}
                                    </p>
                                    <p v-if="transaction.due_date">
                                        Due
                                        {{ formatDate(transaction.due_date) }}
                                    </p>
                                    <p v-if="transaction.returned_at">
                                        In
                                        {{
                                            formatDate(transaction.returned_at)
                                        }}
                                    </p>
                                    <p v-if="transaction.status === 'pending'">
                                        Requested
                                        {{
                                            formatDate(transaction.requested_at)
                                        }}
                                    </p>
                                </td>
                                <td class="py-3">
                                    <StatusBadge
                                        :status="transaction.status"
                                        :label="transaction.status_label"
                                    />
                                    <p
                                        v-if="transaction.is_overdue"
                                        class="mt-1 text-xs text-[#B4533F]"
                                    >
                                        {{ transaction.days_late }} days late
                                    </p>
                                    <p
                                        v-if="transaction.renewal_requested"
                                        class="mt-1 text-xs text-[#8a6a24]"
                                    >
                                        Renewal requested
                                    </p>
                                </td>
                                <td class="py-3 text-sm">
                                    <span v-if="transaction.fine">
                                        {{
                                            formatCurrency(
                                                transaction.fine.amount,
                                            )
                                        }}
                                    </span>
                                    <span v-else class="text-muted-foreground"
                                        >—</span
                                    >
                                </td>
                                <td class="py-3">
                                    <div
                                        class="flex flex-wrap justify-end gap-1"
                                    >
                                        <template
                                            v-if="
                                                transaction.status === 'pending'
                                            "
                                        >
                                            <Button
                                                size="sm"
                                                :disabled="processing"
                                                @click="approve(transaction)"
                                            >
                                                Approve
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                :disabled="processing"
                                                @click="openReject(transaction)"
                                            >
                                                Reject
                                            </Button>
                                        </template>

                                        <template
                                            v-else-if="
                                                [
                                                    'approved',
                                                    'overdue',
                                                ].includes(transaction.status)
                                            "
                                        >
                                            <Button
                                                size="sm"
                                                :disabled="processing"
                                                @click="
                                                    returnTarget = transaction
                                                "
                                            >
                                                Return
                                            </Button>
                                            <template
                                                v-if="
                                                    transaction.renewal_requested
                                                "
                                            >
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    :disabled="processing"
                                                    @click="
                                                        post(
                                                            approveRenewal.url(
                                                                transaction.id,
                                                            ),
                                                        )
                                                    "
                                                >
                                                    Approve renewal
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    :disabled="processing"
                                                    @click="
                                                        post(
                                                            rejectRenewal.url(
                                                                transaction.id,
                                                            ),
                                                        )
                                                    "
                                                >
                                                    Decline
                                                </Button>
                                            </template>
                                        </template>

                                        <span
                                            v-else
                                            class="text-xs text-muted-foreground"
                                            >No actions</span
                                        >
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    v-if="transactions.data.length > 0"
                    :paginator="transactions"
                    class="mt-4"
                />
            </CardContent>
        </Card>
    </div>

    <Dialog
        :open="rejectTarget !== null"
        @update:open="(open) => (!open ? (rejectTarget = null) : null)"
    >
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Reject request</DialogTitle>
                <DialogDescription>
                    {{ rejectTarget?.user?.name }} requested “{{
                        rejectTarget?.book?.title
                    }}”.
                </DialogDescription>
            </DialogHeader>

            <Field label="Reason (optional)" for="reason">
                <textarea
                    id="reason"
                    v-model="rejectReason"
                    rows="3"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    placeholder="Let the borrower know why the request was declined."
                />
            </Field>

            <DialogFooter>
                <Button variant="outline" @click="rejectTarget = null"
                    >Cancel</Button
                >
                <Button
                    variant="destructive"
                    :disabled="processing"
                    @click="confirmReject"
                >
                    Reject request
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :model-value="returnTarget !== null"
        title="Process this return?"
        :description="`Confirm that “${returnTarget?.book?.title ?? ''}” has been returned. Any overdue fine will be assessed automatically.`"
        confirm-label="Process return"
        :destructive="false"
        :processing="processing"
        @update:model-value="returnTarget = null"
        @confirm="confirmReturn"
    />
</template>
