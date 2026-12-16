<script setup lang="ts">
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookCopy as BookCopyIcon,
    Pencil,
    Plus,
    Star,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import ConfirmDialog from '@/components/library/ConfirmDialog.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import Field from '@/components/library/Field.vue';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatDate, formatDateTime } from '@/lib/format';
import { dashboard } from '@/routes';
import {
    destroy as destroyBook,
    edit as editBook,
    index as booksIndex,
    show as showBook,
} from '@/routes/admin/books';
import {
    destroy as destroyCopy,
    store as storeCopy,
    update as updateCopy,
} from '@/routes/admin/copies';
import type { Book, BookCopy, BookReview, Borrowing } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Books', href: booksIndex() },
            { title: 'Book details' },
        ],
    },
});

const props = defineProps<{
    book: Book;
    copies: BookCopy[];
    reviews: BookReview[];
    transactions: Borrowing[];
    activeLoans: number;
    hasOpenLoans: boolean;
}>();

usePoll(5_000, {
    only: [
        'book',
        'copies',
        'reviews',
        'transactions',
        'activeLoans',
        'hasOpenLoans',
    ],
});

const copyDialogOpen = ref(false);
const editingCopy = ref<BookCopy | null>(null);
const copyToDelete = ref<BookCopy | null>(null);
const bookDeleteOpen = ref(false);
const bookDeleteError = ref(false);

const copyForm = useForm({
    copy_code: '',
    shelf_location: '',
    condition: 'good',
    status: 'available',
    notes: '',
});

function openCreateCopy(): void {
    editingCopy.value = null;
    copyForm.reset();
    copyForm.clearErrors();
    copyDialogOpen.value = true;
}

function openEditCopy(copy: BookCopy): void {
    editingCopy.value = copy;
    copyForm.clearErrors();
    copyForm.copy_code = copy.copy_code;
    copyForm.shelf_location = copy.shelf_location ?? '';
    copyForm.condition = copy.condition;
    copyForm.status = copy.status;
    copyForm.notes = copy.notes ?? '';
    copyDialogOpen.value = true;
}

function submitCopy(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            copyDialogOpen.value = false;
            copyForm.reset();
            editingCopy.value = null;
        },
    };

    if (editingCopy.value) {
        copyForm.patch(updateCopy.url(editingCopy.value.id), options);
    } else {
        copyForm.post(storeCopy.url({ book: props.book.id }), options);
    }
}

function deleteCopy(): void {
    if (!copyToDelete.value) {
        return;
    }

    router.delete(destroyCopy.url(copyToDelete.value.id), {
        preserveScroll: true,
        onFinish: () => {
            copyToDelete.value = null;
        },
    });
}

function deleteBook(): void {
    if (bookDeleteError.value) {
        bookDeleteOpen.value = false;
        return;
    }

    if (props.hasOpenLoans) {
        bookDeleteError.value = true;
        return;
    }

    router.delete(destroyBook.url(props.book.id));
}

function openBookDeleteDialog(): void {
    bookDeleteError.value = false;
    bookDeleteOpen.value = true;
}

function closeBookDeleteDialog(isOpen: boolean): void {
    bookDeleteOpen.value = isOpen;

    if (!isOpen) {
        bookDeleteError.value = false;
    }
}
</script>

<template>
    <Head :title="book.title" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader :title="book.title" :description="`by ${book.author}`">
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="booksIndex()">
                        <ArrowLeft class="size-4" />
                        Back
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="editBook(book.id)">
                        <Pencil class="size-4" />
                        Edit
                    </Link>
                </Button>
                <Button variant="destructive" @click="openBookDeleteDialog">
                    <Trash2 class="size-4" />
                    Delete
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
            <Card class="h-fit">
                <CardContent class="space-y-4 pt-6">
                    <BookCover
                        :src="book.cover_url"
                        :title="book.title"
                        class="mx-auto aspect-[2/3] w-full max-w-[220px]"
                    />
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">ISBN</span>
                            <span class="text-right font-medium">{{
                                book.isbn
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Category</span>
                            <span class="text-right font-medium">
                                {{ book.category?.name ?? 'Uncategorized' }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Publisher</span>
                            <span class="text-right font-medium">{{
                                book.publisher ?? '—'
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Year</span>
                            <span class="text-right font-medium">
                                {{ book.publication_year ?? '—' }}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="flex flex-col gap-6">
                <div class="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        title="Total copies"
                        :value="book.copies_count ?? copies.length"
                        :icon="BookCopyIcon"
                        tone="tan"
                    />
                    <StatCard
                        title="Available"
                        :value="book.available_copies_count ?? 0"
                        :icon="BookCopyIcon"
                        tone="sage"
                    />
                    <StatCard
                        title="On loan"
                        :value="activeLoans"
                        :icon="BookCopyIcon"
                        tone="blue"
                    />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Description</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ book.description || 'No description provided.' }}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <div
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <div>
                                <CardTitle>Borrower reviews</CardTitle>
                                <CardDescription>
                                    {{ book.reviews_count ?? 0 }} review(s)
                                </CardDescription>
                            </div>
                            <div
                                v-if="(book.reviews_count ?? 0) > 0"
                                class="flex items-center gap-1.5 text-sm font-semibold"
                            >
                                <Star
                                    class="size-4 fill-[#D4AA7D] text-[#8a6234]"
                                    aria-hidden="true"
                                />
                                {{
                                    Number(
                                        book.reviews_avg_rating ?? 0,
                                    ).toFixed(1)
                                }}
                                / 5
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="reviews.length === 0"
                            title="No reviews yet"
                            description="Borrower ratings and reviews will appear here."
                        />
                        <div v-else class="divide-y">
                            <article
                                v-for="review in reviews"
                                :key="review.id"
                                class="space-y-2 py-4 first:pt-0 last:pb-0"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <div>
                                        <p class="text-sm font-semibold">
                                            {{ review.user.name }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{
                                                formatDateTime(
                                                    review.created_at,
                                                )
                                            }}
                                        </p>
                                    </div>
                                    <div
                                        class="flex items-center gap-0.5"
                                        :aria-label="`${review.rating} out of 5 stars`"
                                    >
                                        <Star
                                            v-for="star in 5"
                                            :key="star"
                                            class="size-4"
                                            :class="
                                                review.rating >= star
                                                    ? 'fill-[#D4AA7D] text-[#8a6234]'
                                                    : 'text-muted-foreground/40'
                                            "
                                            aria-hidden="true"
                                        />
                                    </div>
                                </div>
                                <p class="text-sm leading-relaxed">
                                    {{ review.body }}
                                </p>
                            </article>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex-row items-center justify-between">
                        <div>
                            <CardTitle>Physical copies</CardTitle>
                            <CardDescription>
                                Each copy has a unique identifier and shelf
                                location.
                            </CardDescription>
                        </div>
                        <Button size="sm" @click="openCreateCopy">
                            <Plus class="size-4" />
                            Add copy
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="copies.length === 0"
                            title="No copies registered"
                            description="Add at least one physical copy so this title can be borrowed."
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="w-full min-w-[520px] text-sm">
                                <thead
                                    class="text-left text-xs text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="pb-2 font-medium">
                                            Copy ID
                                        </th>
                                        <th class="pb-2 font-medium">Shelf</th>
                                        <th class="pb-2 font-medium">
                                            Condition
                                        </th>
                                        <th class="pb-2 font-medium">Status</th>
                                        <th class="pb-2 text-right font-medium">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr v-for="copy in copies" :key="copy.id">
                                        <td class="py-2.5 font-medium">
                                            {{ copy.copy_code }}
                                        </td>
                                        <td
                                            class="py-2.5 text-muted-foreground"
                                        >
                                            {{ copy.shelf_location ?? '—' }}
                                        </td>
                                        <td class="py-2.5">
                                            <StatusBadge
                                                :status="copy.condition"
                                                :label="
                                                    copy.condition
                                                        .charAt(0)
                                                        .toUpperCase() +
                                                    copy.condition.slice(1)
                                                "
                                            />
                                        </td>
                                        <td class="py-2.5">
                                            <StatusBadge
                                                :status="copy.status"
                                                :label="
                                                    copy.status
                                                        .charAt(0)
                                                        .toUpperCase() +
                                                    copy.status.slice(1)
                                                "
                                            />
                                        </td>
                                        <td class="py-2.5">
                                            <div class="flex justify-end gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    @click="openEditCopy(copy)"
                                                >
                                                    <Pencil class="size-3.5" />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    class="text-destructive"
                                                    @click="copyToDelete = copy"
                                                >
                                                    <Trash2 class="size-3.5" />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Recent transactions</CardTitle>
                        <CardDescription
                            >Latest borrowing activity for this
                            title.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="transactions.length === 0"
                            title="No transactions"
                            description="Borrowing requests for this book will appear here."
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="w-full min-w-[620px] text-sm">
                                <thead
                                    class="text-left text-xs text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="pb-2 font-medium">
                                            Borrower
                                        </th>
                                        <th class="pb-2 font-medium">Copy</th>
                                        <th class="pb-2 font-medium">
                                            Requested
                                        </th>
                                        <th class="pb-2 font-medium">Due</th>
                                        <th class="pb-2 font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr
                                        v-for="transaction in transactions"
                                        :key="transaction.id"
                                    >
                                        <td class="py-2.5">
                                            {{ transaction.user?.name }}
                                        </td>
                                        <td
                                            class="py-2.5 text-muted-foreground"
                                        >
                                            {{
                                                transaction.copy?.copy_code ??
                                                '—'
                                            }}
                                        </td>
                                        <td
                                            class="py-2.5 text-muted-foreground"
                                        >
                                            {{
                                                formatDate(
                                                    transaction.requested_at,
                                                )
                                            }}
                                        </td>
                                        <td
                                            class="py-2.5 text-muted-foreground"
                                        >
                                            {{
                                                formatDate(transaction.due_date)
                                            }}
                                        </td>
                                        <td class="py-2.5">
                                            <StatusBadge
                                                :status="transaction.status"
                                                :label="
                                                    transaction.status_label
                                                "
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>

    <Dialog v-model:open="copyDialogOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>
                    {{ editingCopy ? 'Edit copy' : 'Add physical copy' }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        editingCopy
                            ? 'Update the copy details and status.'
                            : 'Register a new physical copy for this title.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submitCopy">
                <Field
                    label="Copy identifier"
                    for="copy_code"
                    :error="copyForm.errors.copy_code"
                >
                    <Input
                        id="copy_code"
                        v-model="copyForm.copy_code"
                        placeholder="CP-0001"
                        required
                    />
                </Field>

                <Field
                    label="Shelf location"
                    for="shelf_location"
                    :error="copyForm.errors.shelf_location"
                >
                    <Input
                        id="shelf_location"
                        v-model="copyForm.shelf_location"
                        placeholder="A-12"
                    />
                </Field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Condition"
                        for="condition"
                        :error="copyForm.errors.condition"
                    >
                        <Select v-model="copyForm.condition">
                            <SelectTrigger id="condition" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="new">New</SelectItem>
                                <SelectItem value="good">Good</SelectItem>
                                <SelectItem value="fair">Fair</SelectItem>
                                <SelectItem value="damaged">Damaged</SelectItem>
                                <SelectItem value="lost">Lost</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <Field
                        label="Status"
                        for="status"
                        :error="copyForm.errors.status"
                    >
                        <Select v-model="copyForm.status">
                            <SelectTrigger id="status" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="available"
                                    >Available</SelectItem
                                >
                                <SelectItem value="borrowed"
                                    >Borrowed</SelectItem
                                >
                                <SelectItem value="reserved"
                                    >Reserved</SelectItem
                                >
                                <SelectItem value="maintenance"
                                    >Maintenance</SelectItem
                                >
                                <SelectItem value="lost">Lost</SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>
                </div>

                <Field label="Notes" for="notes" :error="copyForm.errors.notes">
                    <Input
                        id="notes"
                        v-model="copyForm.notes"
                        placeholder="Optional notes"
                    />
                </Field>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="copyDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="copyForm.processing">
                        {{ editingCopy ? 'Save copy' : 'Add copy' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :model-value="copyToDelete !== null"
        title="Delete this copy?"
        :description="`Copy ${copyToDelete?.copy_code ?? ''} will be permanently removed. This cannot be undone.`"
        confirm-label="Delete copy"
        @update:model-value="copyToDelete = null"
        @confirm="deleteCopy"
    />

    <ConfirmDialog
        :model-value="bookDeleteOpen"
        :title="
            bookDeleteError ? 'Cannot delete this book' : 'Delete this book?'
        "
        :description="
            bookDeleteError
                ? 'This book can\'t be deleted while it has pending requests or active loans.'
                : 'This book and all of its copies will be permanently removed.'
        "
        :confirm-label="bookDeleteError ? 'Okay' : 'Delete book'"
        :destructive="!bookDeleteError"
        @update:model-value="closeBookDeleteDialog"
        @confirm="deleteBook"
    />
</template>
