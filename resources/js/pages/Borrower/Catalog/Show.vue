<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpen,
    CheckCircle2,
    Clock,
    LibraryBig,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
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
import { formatDate } from '@/lib/format';
import { index as borrowingsIndex } from '@/routes/borrowings';
import {
    borrow as borrowBook,
    index as catalogIndex,
    reserve as reserveBook,
} from '@/routes/catalog';
import { index as reservationsIndex } from '@/routes/reservations';
import type { Book, Borrowing } from '@/types';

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
}>();

const page = usePage();
const processing = ref(false);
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
    </div>
</template>
