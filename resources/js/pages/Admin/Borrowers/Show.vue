<script setup lang="ts">
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookMarked,
    CalendarClock,
    Pencil,
    Power,
    Wallet,
} from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/library/EmptyState.vue';
import Field from '@/components/library/Field.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatCurrency, formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import {
    index as borrowersIndex,
    show as showBorrower,
    toggle as toggleBorrower,
    update as updateBorrower,
} from '@/routes/admin/borrowers';
import type {
    BorrowerSummary,
    Borrowing,
    Fine,
    Paginator,
    Reservation,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Borrowers', href: borrowersIndex() },
            { title: 'Borrower details' },
        ],
    },
});

const props = defineProps<{
    borrower: BorrowerSummary;
    tab: string;
    stats: {
        active_loans: number;
        overdue: number;
        total_loans: number;
        unpaid_fines: number;
    };
    history: Paginator<Borrowing>;
    fines: Fine[];
    reservations: Reservation[];
}>();

usePoll(5_000, {
    only: ['borrower', 'stats', 'history', 'fines', 'reservations'],
});

const editOpen = ref(false);

const form = useForm({
    name: props.borrower.name,
    email: props.borrower.email,
    phone: props.borrower.phone ?? '',
    address: props.borrower.address ?? '',
    is_active: props.borrower.is_active,
});

function changeTab(tab: string): void {
    router.get(
        showBorrower.url(props.borrower.id),
        { tab },
        { preserveState: true },
    );
}

function toggleAccount(): void {
    router.post(
        toggleBorrower.url(props.borrower.id),
        {},
        { preserveScroll: true },
    );
}

function submitEdit(): void {
    form.patch(updateBorrower.url(props.borrower.id), {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

const tabs = [
    { key: 'active', label: 'Active loans' },
    { key: 'overdue', label: 'Overdue' },
    { key: 'history', label: 'History' },
];
</script>

<template>
    <Head :title="borrower.name" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader :title="borrower.name" :description="borrower.email">
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="borrowersIndex()">
                        <ArrowLeft class="size-4" />
                        Back
                    </Link>
                </Button>
                <Button variant="outline" @click="editOpen = true">
                    <Pencil class="size-4" />
                    Edit
                </Button>
                <Button
                    :variant="borrower.is_active ? 'destructive' : 'default'"
                    @click="toggleAccount"
                >
                    <Power class="size-4" />
                    {{ borrower.is_active ? 'Deactivate' : 'Activate' }}
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="Active loans"
                :value="stats.active_loans"
                :icon="BookMarked"
                tone="tan"
            />
            <StatCard
                title="Overdue"
                :value="stats.overdue"
                :icon="CalendarClock"
                tone="dark"
            />
            <StatCard
                title="Total loans"
                :value="stats.total_loans"
                :icon="BookMarked"
                tone="sage"
            />
            <StatCard
                title="Unpaid fines"
                :value="formatCurrency(stats.unpaid_fines)"
                :icon="Wallet"
                tone="cream"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Account information</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-muted-foreground uppercase">
                            Membership ID
                        </p>
                        <p class="font-medium">
                            {{ borrower.membership_code ?? '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground uppercase">
                            Account status
                        </p>
                        <StatusBadge
                            :status="borrower.is_active ? 'active' : 'inactive'"
                            :label="borrower.is_active ? 'Active' : 'Inactive'"
                        />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground uppercase">
                            Phone
                        </p>
                        <p class="font-medium">{{ borrower.phone ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground uppercase">
                            Registered
                        </p>
                        <p class="font-medium">
                            {{ formatDate(borrower.created_at) }}
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-muted-foreground uppercase">
                            Address
                        </p>
                        <p class="font-medium">{{ borrower.address ?? '—' }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Reservations</CardTitle>
                    <CardDescription
                        >Current queues and history.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <EmptyState
                        v-if="reservations.length === 0"
                        title="No reservations"
                        description="This borrower has no reservations."
                    />
                    <ul v-else class="space-y-2">
                        <li
                            v-for="reservation in reservations"
                            :key="reservation.id"
                            class="flex items-center justify-between gap-2 text-sm"
                        >
                            <span class="truncate">{{
                                reservation.book?.title
                            }}</span>
                            <StatusBadge
                                :status="reservation.status"
                                :label="reservation.status_label"
                            />
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader
                class="flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle>Borrowing history</CardTitle>
                    <CardDescription>Loans for this borrower.</CardDescription>
                </div>
                <div class="flex rounded-lg bg-muted p-1">
                    <button
                        v-for="item in tabs"
                        :key="item.key"
                        class="rounded-md px-3 py-1.5 text-sm transition-colors"
                        :class="
                            tab === item.key
                                ? 'bg-card text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="changeTab(item.key)"
                    >
                        {{ item.label }}
                    </button>
                </div>
            </CardHeader>
            <CardContent>
                <EmptyState
                    v-if="history.data.length === 0"
                    title="No records"
                    description="There are no borrowing records for this view."
                />
                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-sm">
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Book</th>
                                <th class="pb-2 font-medium">Copy</th>
                                <th class="pb-2 font-medium">Borrowed</th>
                                <th class="pb-2 font-medium">Due</th>
                                <th class="pb-2 font-medium">Returned</th>
                                <th class="pb-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="loan in history.data" :key="loan.id">
                                <td class="py-2.5 font-medium">
                                    {{ loan.book?.title }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    {{ loan.copy?.copy_code ?? '—' }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    {{ formatDate(loan.borrowed_at) }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    {{ formatDate(loan.due_date) }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    {{ formatDate(loan.returned_at) }}
                                </td>
                                <td class="py-2.5">
                                    <StatusBadge
                                        :status="loan.status"
                                        :label="loan.status_label"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    v-if="history.data.length > 0"
                    :paginator="history"
                    class="mt-4"
                />
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Fines</CardTitle>
                <CardDescription>Assessed fines and payments.</CardDescription>
            </CardHeader>
            <CardContent>
                <EmptyState
                    v-if="fines.length === 0"
                    title="No fines"
                    description="This borrower has no fines on record."
                />
                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[520px] text-sm">
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Book</th>
                                <th class="pb-2 font-medium">Assessed</th>
                                <th class="pb-2 font-medium">Days late</th>
                                <th class="pb-2 text-right font-medium">
                                    Amount
                                </th>
                                <th class="pb-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="fine in fines" :key="fine.id">
                                <td class="py-2.5">
                                    {{ fine.transaction?.book?.title ?? '—' }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    {{ formatDate(fine.assessed_at) }}
                                </td>
                                <td class="py-2.5">{{ fine.days_late }}</td>
                                <td class="py-2.5 text-right font-medium">
                                    {{ formatCurrency(fine.amount) }}
                                </td>
                                <td class="py-2.5">
                                    <StatusBadge
                                        :status="fine.status"
                                        :label="fine.status"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>

    <Dialog v-model:open="editOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Edit borrower</DialogTitle>
                <DialogDescription>
                    Update account details for {{ borrower.name }}.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submitEdit">
                <Field label="Name" for="name" :error="form.errors.name">
                    <Input id="name" v-model="form.name" required />
                </Field>

                <Field label="Email" for="email" :error="form.errors.email">
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                    />
                </Field>

                <Field label="Phone" for="phone" :error="form.errors.phone">
                    <Input id="phone" v-model="form.phone" />
                </Field>

                <Field
                    label="Address"
                    for="address"
                    :error="form.errors.address"
                >
                    <textarea
                        id="address"
                        v-model="form.address"
                        rows="3"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                </Field>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 accent-[#272727] dark:accent-[#D4AA7D]"
                    />
                    Account is active
                </label>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing"
                        >Save changes</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
