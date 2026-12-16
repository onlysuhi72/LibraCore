<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { BookMarked, Clock, RefreshCw, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
import StatusBadge from '@/components/library/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatCurrency, formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import {
    cancel as cancelBorrowing,
    index as borrowingsIndex,
    renew as renewBorrowing,
} from '@/routes/borrowings';
import { index as catalogIndex } from '@/routes/catalog';
import type { Borrowing, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My borrowings', href: borrowingsIndex() }],
    },
});

const props = defineProps<{
    borrowings: Paginator<Borrowing>;
    tab: string;
    counts: { active: number; pending: number; history: number };
}>();

const processing = ref<string | null>(null);

usePoll(5_000, { only: ['borrowings', 'counts'] });

const tabs = computed(() => [
    { key: 'active', label: 'Borrowed', count: props.counts.active },
    { key: 'pending', label: 'Requests', count: props.counts.pending },
    { key: 'history', label: 'History', count: props.counts.history },
]);

function changeTab(tab: string): void {
    router.get(borrowingsIndex.url(), { tab }, { preserveState: true });
}

function act(url: string, key: string): void {
    processing.value = key;
    router.post(
        url,
        {},
        { preserveScroll: true, onFinish: () => (processing.value = null) },
    );
}
</script>

<template>
    <Head title="My borrowings" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="My borrowings"
            description="Track your loans, requests, and renewal statuses."
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="catalogIndex()">Browse books</Link>
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                class="flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <CardTitle>Borrowing records</CardTitle>
                <div class="flex rounded-lg bg-muted p-1">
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
            </CardHeader>

            <CardContent>
                <EmptyState
                    v-if="borrowings.data.length === 0"
                    title="No records here"
                    description="Borrow a book from the catalog to see it here."
                    :icon="BookMarked"
                >
                    <template #action>
                        <Button size="sm" as-child>
                            <Link :href="catalogIndex()">Browse books</Link>
                        </Button>
                    </template>
                </EmptyState>

                <ul v-else class="space-y-3">
                    <li
                        v-for="loan in borrowings.data"
                        :key="loan.id"
                        class="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center"
                    >
                        <BookCover
                            :src="loan.book?.cover_url"
                            :title="loan.book?.title ?? 'Book'"
                            class="h-20 w-14 shrink-0"
                        />

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">
                                    {{ loan.book?.title }}
                                </p>
                                <StatusBadge
                                    :status="loan.status"
                                    :label="loan.status_label"
                                />
                                <StatusBadge
                                    v-if="loan.renewal_requested"
                                    status="pending"
                                    label="Renewal pending"
                                />
                            </div>
                            <p class="text-sm text-muted-foreground">
                                {{ loan.book?.author }}
                            </p>

                            <div
                                class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
                            >
                                <span v-if="loan.borrowed_at">
                                    Borrowed {{ formatDate(loan.borrowed_at) }}
                                </span>
                                <span v-if="loan.due_date">
                                    Due {{ formatDate(loan.due_date) }}
                                </span>
                                <span v-if="loan.returned_at">
                                    Returned {{ formatDate(loan.returned_at) }}
                                </span>
                                <span v-if="loan.status === 'pending'">
                                    Requested
                                    {{ formatDate(loan.requested_at) }}
                                </span>
                                <span v-if="loan.copy?.copy_code">
                                    Copy {{ loan.copy.copy_code }}
                                </span>
                            </div>

                            <p
                                v-if="loan.is_overdue"
                                class="mt-1 text-xs text-[#B4533F]"
                            >
                                {{ loan.days_late }} day(s) overdue — please
                                return this book.
                            </p>
                            <p
                                v-if="loan.rejection_reason"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Reason: {{ loan.rejection_reason }}
                            </p>
                            <p
                                v-if="loan.fine"
                                class="mt-1 text-xs text-[#B4533F]"
                            >
                                Fine: {{ formatCurrency(loan.fine.amount) }} ({{
                                    loan.fine.status
                                }})
                            </p>
                        </div>

                        <div
                            class="flex shrink-0 flex-wrap gap-2 sm:justify-end"
                        >
                            <Button
                                v-if="loan.status === 'pending'"
                                variant="outline"
                                size="sm"
                                :disabled="processing === `cancel-${loan.id}`"
                                @click="
                                    act(
                                        cancelBorrowing.url(loan.id),
                                        `cancel-${loan.id}`,
                                    )
                                "
                            >
                                <X class="size-3.5" />
                                Cancel request
                            </Button>

                            <template
                                v-if="
                                    ['approved', 'overdue'].includes(
                                        loan.status,
                                    )
                                "
                            >
                                <Button
                                    v-if="!loan.renewal_requested"
                                    variant="outline"
                                    size="sm"
                                    :disabled="
                                        processing === `renew-${loan.id}`
                                    "
                                    @click="
                                        act(
                                            renewBorrowing.url(loan.id),
                                            `renew-${loan.id}`,
                                        )
                                    "
                                >
                                    <RefreshCw class="size-3.5" />
                                    Request renewal
                                </Button>
                                <span
                                    v-else
                                    class="flex items-center gap-1 text-xs text-muted-foreground"
                                >
                                    <Clock class="size-3.5" />
                                    Awaiting approval
                                </span>
                            </template>
                        </div>
                    </li>
                </ul>

                <Pagination
                    v-if="borrowings.data.length > 0"
                    :paginator="borrowings"
                    class="mt-4"
                />
            </CardContent>
        </Card>
    </div>
</template>
