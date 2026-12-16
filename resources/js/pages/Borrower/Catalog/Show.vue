<script setup lang="ts">
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpen,
    CheckCircle2,
    Clock,
    LibraryBig,
    Pencil,
    Star,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import ConfirmDialog from '@/components/library/ConfirmDialog.vue';
import PageHeader from '@/components/library/PageHeader.vue';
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
import {
    destroy as deleteReview,
    store as storeReview,
    update as updateReview,
} from '@/routes/catalog/reviews';
import { formatDate } from '@/lib/format';
import { index as borrowingsIndex } from '@/routes/borrowings';
import {
    borrow as borrowBook,
    index as catalogIndex,
    reserve as reserveBook,
} from '@/routes/catalog';
import { index as reservationsIndex } from '@/routes/reservations';
import type { Book, BookReview, Borrowing } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Browse books', href: catalogIndex() },
            { title: 'Book details' },
        ],
    },
});

const props = defineProps<{
    book: Book;
    userRequest: Borrowing | null;
    userReservation: {
        id: number;
        status: string;
        status_label: string;
        position: number | null;
        expires_at: string | null;
    } | null;
    queueLength: number;
    canReview: boolean;
    userReview: BookReview | null;
    reviews: BookReview[];
}>();

usePoll(5_000, {
    only: [
        'book',
        'userRequest',
        'userReservation',
        'queueLength',
        'canReview',
        'userReview',
        'reviews',
    ],
});

const page = usePage();
const processing = ref(false);
const editReviewOpen = ref(false);
const deleteReviewOpen = ref(false);
const reviewForm = useForm({
    rating: props.userReview?.rating ?? 0,
    body: props.userReview?.body ?? '',
});
const reviewStars = [1, 2, 3, 4, 5];
const error = computed(
    () => (page.props.errors as Record<string, string>).book,
);

const availableCount = computed(() => props.book.available_copies_count ?? 0);
const hasActiveRequest = computed(() =>
    ['pending', 'approved', 'overdue'].includes(
        props.userRequest?.status ?? '',
    ),
);

function submit(url: string): void {
    processing.value = true;
    router.post(
        url,
        {},
        {
            preserveScroll: true,
            onFinish: () => (processing.value = false),
        },
    );
}

function submitReview(): void {
    reviewForm.post(storeReview.url(props.book.id), { preserveScroll: true });
}

function openReviewEditor(): void {
    if (!props.userReview) {
        return;
    }

    reviewForm.rating = props.userReview.rating;
    reviewForm.body = props.userReview.body;
    reviewForm.clearErrors();
    editReviewOpen.value = true;
}

function updateBorrowerReview(): void {
    if (!props.userReview) {
        return;
    }

    reviewForm.put(
        updateReview.url({ book: props.book.id, review: props.userReview.id }),
        {
            preserveScroll: true,
            onSuccess: () => (editReviewOpen.value = false),
        },
    );
}

function deleteBorrowerReview(): void {
    if (!props.userReview) {
        return;
    }

    router.delete(
        deleteReview.url({ book: props.book.id, review: props.userReview.id }),
        {
            preserveScroll: true,
            onFinish: () => (deleteReviewOpen.value = false),
        },
    );
}
</script>

<template>
    <Head :title="book.title" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader :title="book.title" :description="`by ${book.author}`">
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="catalogIndex()">
                        <ArrowLeft class="size-4" />
                        Back to catalog
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="error"
            class="rounded-lg border border-[#C46A56]/40 bg-[#C46A56]/10 px-4 py-3 text-sm text-[#8f4432]"
        >
            {{ error }}
        </div>

        <div class="grid gap-6 lg:grid-cols-[300px_1fr]">
            <Card class="h-fit">
                <CardContent class="space-y-5 pt-6">
                    <BookCover
                        :src="book.cover_url"
                        :title="book.title"
                        class="mx-auto aspect-[2/3] w-full max-w-[240px]"
                    />

                    <div
                        class="rounded-lg border p-3 text-sm"
                        :class="
                            availableCount > 0
                                ? 'border-[#D2D8B3] bg-[#D2D8B3]/20'
                                : 'border-[#EFD09E] bg-[#EFD09E]/20'
                        "
                    >
                        <p class="flex items-center gap-2 font-medium">
                            <LibraryBig class="size-4" />
                            {{ availableCount }} of
                            {{ book.copies_count ?? 0 }} copies available
                        </p>
                        <p
                            v-if="queueLength > 0"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{ queueLength }} borrower(s) in the reservation
                            queue
                        </p>
                    </div>

                    <div
                        v-if="hasActiveRequest && userRequest"
                        class="space-y-2"
                    >
                        <p class="text-xs text-muted-foreground uppercase">
                            Your request
                        </p>
                        <StatusBadge
                            :status="userRequest.status"
                            :label="userRequest.status_label"
                        />
                        <p
                            v-if="userRequest.status === 'pending'"
                            class="text-xs text-muted-foreground"
                        >
                            Requested
                            {{ formatDate(userRequest.requested_at) }}. Waiting
                            for librarian approval.
                        </p>
                        <p
                            v-else-if="userRequest.due_date"
                            class="text-xs text-muted-foreground"
                        >
                            Due {{ formatDate(userRequest.due_date) }}.
                        </p>
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="borrowingsIndex()"
                                >View my borrowings</Link
                            >
                        </Button>
                    </div>

                    <div v-else-if="availableCount > 0" class="space-y-2">
                        <Button
                            class="w-full"
                            :disabled="processing"
                            @click="submit(borrowBook.url(book.id))"
                        >
                            <CheckCircle2 class="size-4" />
                            {{
                                processing ? 'Submitting…' : 'Request to borrow'
                            }}
                        </Button>
                        <p class="text-center text-xs text-muted-foreground">
                            Your request will be reviewed by a librarian.
                        </p>
                    </div>

                    <div v-else class="space-y-2">
                        <template v-if="userReservation">
                            <p class="text-xs text-muted-foreground uppercase">
                                Your reservation
                            </p>
                            <StatusBadge
                                :status="userReservation.status"
                                :label="userReservation.status_label"
                            />
                            <p class="text-xs text-muted-foreground">
                                <template
                                    v-if="userReservation.status === 'ready'"
                                >
                                    Ready for pickup until
                                    {{
                                        formatDate(userReservation.expires_at)
                                    }}.
                                </template>
                                <template v-else>
                                    Queue position
                                    {{ userReservation.position ?? '—' }}.
                                </template>
                            </p>
                            <Button
                                variant="outline"
                                size="sm"
                                class="w-full"
                                as-child
                            >
                                <Link :href="reservationsIndex()"
                                    >Manage reservation</Link
                                >
                            </Button>
                        </template>
                        <template v-else>
                            <Button
                                class="w-full"
                                :disabled="processing"
                                @click="submit(reserveBook.url(book.id))"
                            >
                                <Clock class="size-4" />
                                {{
                                    processing
                                        ? 'Reserving…'
                                        : 'Reserve this book'
                                }}
                            </Button>
                            <p
                                class="text-center text-xs text-muted-foreground"
                            >
                                All copies are out. Join the queue and we will
                                notify you when one is available.
                            </p>
                        </template>
                    </div>
                </CardContent>
            </Card>

            <div class="flex flex-col gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>About this book</CardTitle>
                        <CardDescription>
                            {{ book.category?.name ?? 'Uncategorized' }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <p class="text-sm leading-relaxed">
                            {{
                                book.description ||
                                'No description provided for this title.'
                            }}
                        </p>

                        <dl
                            class="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2"
                        >
                            <div>
                                <dt
                                    class="text-xs text-muted-foreground uppercase"
                                >
                                    Author
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {{ book.author }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs text-muted-foreground uppercase"
                                >
                                    Publisher
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {{ book.publisher ?? '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs text-muted-foreground uppercase"
                                >
                                    Publication year
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {{ book.publication_year ?? '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs text-muted-foreground uppercase"
                                >
                                    ISBN
                                </dt>
                                <dd class="mt-0.5 font-medium">
                                    {{ book.isbn }}
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <BookOpen class="size-4" />
                            Borrowing information
                        </CardTitle>
                    </CardHeader>
                    <CardContent
                        class="space-y-2 text-sm text-muted-foreground"
                    >
                        <p>
                            Borrowing requests are reviewed by library staff
                            before a copy is assigned.
                        </p>
                        <p>
                            Please return books by the due date to avoid overdue
                            fines.
                        </p>
                        <p>
                            Unavailable titles can be reserved, and you will be
                            notified when a copy is ready.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>

        <Card>
            <CardHeader class="border-b">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle>Ratings &amp; reviews</CardTitle>
                        <CardDescription>
                            {{ book.reviews_count ?? 0 }} borrower review(s)
                        </CardDescription>
                    </div>
                    <div
                        v-if="(book.reviews_count ?? 0) > 0"
                        class="flex items-center gap-1.5 text-sm font-semibold"
                    >
                        <Star class="size-4 fill-[#D4AA7D] text-[#8a6234]" />
                        {{ Number(book.reviews_avg_rating ?? 0).toFixed(1) }}
                        / 5
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-6 pt-5">
                <form
                    v-if="canReview"
                    class="rounded-xl border bg-muted/20 p-4 sm:p-5"
                    @submit.prevent="submitReview"
                >
                    <h3 class="font-semibold">Share your experience</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Your book has been returned. Leave a rating and review
                        for other borrowers.
                    </p>

                    <div class="mt-4 grid gap-2">
                        <label class="text-sm font-medium" for="review-rating">
                            Your rating
                        </label>
                        <div
                            id="review-rating"
                            class="flex items-center gap-1"
                            role="group"
                            aria-label="Choose a rating from one to five stars"
                        >
                            <button
                                v-for="star in reviewStars"
                                :key="star"
                                type="button"
                                :aria-label="`${star} out of 5 stars`"
                                :aria-pressed="reviewForm.rating === star"
                                class="rounded p-1 transition-colors hover:bg-[#D4AA7D]/15 focus-visible:ring-2 focus-visible:ring-ring"
                                @click="reviewForm.rating = star"
                            >
                                <Star
                                    class="size-7"
                                    :class="
                                        reviewForm.rating >= star
                                            ? 'fill-[#D4AA7D] text-[#8a6234]'
                                            : 'text-muted-foreground'
                                    "
                                />
                            </button>
                        </div>
                        <p
                            v-if="reviewForm.errors.rating"
                            class="text-xs text-destructive"
                        >
                            {{ reviewForm.errors.rating }}
                        </p>
                    </div>

                    <div class="mt-4 grid gap-2">
                        <label class="text-sm font-medium" for="review-body">
                            Your review
                        </label>
                        <textarea
                            id="review-body"
                            v-model="reviewForm.body"
                            rows="4"
                            maxlength="2000"
                            required
                            placeholder="What did you think of this book?"
                            class="w-full resize-y rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        />
                        <p
                            v-if="reviewForm.errors.body"
                            class="text-xs text-destructive"
                        >
                            {{ reviewForm.errors.body }}
                        </p>
                    </div>

                    <Button
                        type="submit"
                        class="mt-4"
                        :disabled="
                            reviewForm.processing || reviewForm.rating === 0
                        "
                    >
                        {{
                            reviewForm.processing
                                ? 'Submitting…'
                                : 'Submit review'
                        }}
                    </Button>
                </form>

                <p
                    v-else-if="!userReview"
                    class="rounded-lg bg-muted/40 px-4 py-3 text-sm text-muted-foreground"
                >
                    You can rate and review this book after your borrowing has
                    been returned.
                </p>

                <div v-if="reviews.length > 0" class="divide-y">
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
                                <p class="text-xs text-muted-foreground">
                                    {{ formatDate(review.created_at) }}
                                </p>
                            </div>
                            <div
                                class="flex items-center gap-0.5"
                                :aria-label="`${review.rating} out of 5 stars`"
                            >
                                <Star
                                    v-for="star in reviewStars"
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
                        <p class="text-sm leading-relaxed">{{ review.body }}</p>
                        <div
                            v-if="userReview?.id === review.id"
                            class="flex justify-end"
                        >
                            <div class="flex items-center gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="openReviewEditor"
                                >
                                    <Pencil class="size-3.5" />
                                    Edit review
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    @click="deleteReviewOpen = true"
                                >
                                    <Trash2 class="size-3.5" />
                                    Delete review
                                </Button>
                            </div>
                        </div>
                    </article>
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    No reviews yet. Be the first to share your thoughts after
                    returning this book.
                </p>
            </CardContent>
        </Card>

        <Dialog v-model:open="editReviewOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Edit your review</DialogTitle>
                    <DialogDescription>
                        Update your rating and review for {{ book.title }}.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="updateBorrowerReview">
                    <div class="grid gap-2">
                        <label
                            class="text-sm font-medium"
                            for="edit-review-rating"
                        >
                            Your rating
                        </label>
                        <div
                            id="edit-review-rating"
                            class="flex items-center gap-1"
                            role="group"
                            aria-label="Choose a rating from one to five stars"
                        >
                            <button
                                v-for="star in reviewStars"
                                :key="star"
                                type="button"
                                :aria-label="`${star} out of 5 stars`"
                                :aria-pressed="reviewForm.rating === star"
                                class="rounded p-1 transition-colors hover:bg-[#D4AA7D]/15 focus-visible:ring-2 focus-visible:ring-ring"
                                @click="reviewForm.rating = star"
                            >
                                <Star
                                    class="size-7"
                                    :class="
                                        reviewForm.rating >= star
                                            ? 'fill-[#D4AA7D] text-[#8a6234]'
                                            : 'text-muted-foreground'
                                    "
                                />
                            </button>
                        </div>
                        <p
                            v-if="reviewForm.errors.rating"
                            class="text-xs text-destructive"
                        >
                            {{ reviewForm.errors.rating }}
                        </p>
                    </div>

                    <div class="grid gap-2">
                        <label
                            class="text-sm font-medium"
                            for="edit-review-body"
                        >
                            Your review
                        </label>
                        <textarea
                            id="edit-review-body"
                            v-model="reviewForm.body"
                            rows="4"
                            maxlength="2000"
                            required
                            class="w-full resize-y rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        />
                        <p
                            v-if="reviewForm.errors.body"
                            class="text-xs text-destructive"
                        >
                            {{ reviewForm.errors.body }}
                        </p>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="reviewForm.processing"
                            @click="editReviewOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="
                                reviewForm.processing || reviewForm.rating === 0
                            "
                        >
                            {{
                                reviewForm.processing
                                    ? 'Saving…'
                                    : 'Save changes'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            v-model="deleteReviewOpen"
            title="Delete your review?"
            :description="`Your rating and review for ${book.title} will be permanently deleted.`"
            confirm-label="Delete review"
            @confirm="deleteBorrowerReview"
        />
    </div>
</template>
