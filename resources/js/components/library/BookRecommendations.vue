<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowRight, Flame, Sparkles, Star } from '@lucide/vue';
import { ref } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import { Button } from '@/components/ui/button';
import { borrow, reserve, show } from '@/routes/catalog';
import type { Book } from '@/types';

defineProps<{
    books: Book[];
    popular: boolean;
}>();

const processingBookId = ref<number | null>(null);

function requestBook(book: Book): void {
    processingBookId.value = book.id;

    router.post(
        (book.available_copies_count ?? 0) > 0
            ? borrow.url(book.id)
            : reserve.url(book.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => (processingBookId.value = null),
        },
    );
}
</script>

<template>
    <section
        v-if="books.length"
        class="space-y-4"
        aria-labelledby="recommendations-heading"
    >
        <div class="flex items-start gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#D2D8B3]/60 text-[#57703a] dark:bg-[#D2D8B3]/15 dark:text-[#D2D8B3]"
            >
                <component :is="popular ? Flame : Sparkles" class="size-5" />
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2
                        id="recommendations-heading"
                        class="text-lg font-semibold tracking-tight"
                    >
                        Recommended for You
                    </h2>
                    <span
                        class="rounded-full border border-border/70 bg-muted/60 px-2 py-0.5 text-[11px] font-medium text-muted-foreground"
                    >
                        {{ popular ? 'Reader favorites' : 'Picked for you' }}
                    </span>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{
                        popular
                            ? 'Reader favorites to help you discover the collection.'
                            : 'Selected from authors and categories you have enjoyed.'
                    }}
                </p>
            </div>
        </div>

        <div
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5"
            aria-label="Recommended books"
        >
            <article
                v-for="book in books"
                :key="book.id"
                class="group min-w-0 overflow-hidden rounded-2xl border bg-gradient-to-br from-card via-card to-muted/60 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#90A9B7] hover:shadow-md"
            >
                <div
                    class="h-1 bg-gradient-to-r from-[#90A9B7] via-[#D2D8B3] to-[#EFD09E]"
                />
                <div class="flex gap-3 p-3 sm:gap-4 sm:p-4">
                    <Link
                        :href="show(book.id)"
                        class="shrink-0 rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :aria-label="`View ${book.title}`"
                    >
                        <BookCover
                            :src="book.cover_url"
                            :title="book.title"
                            class="h-36 w-24 rounded-xl shadow-md transition-transform duration-200 group-hover:scale-[1.02] sm:h-40 sm:w-27"
                        />
                    </Link>
                    <div class="flex min-w-0 flex-1 flex-col items-start">
                        <span
                            class="max-w-full truncate rounded-full bg-secondary px-2.5 py-1 text-[11px] font-medium text-secondary-foreground"
                        >
                            {{ book.category?.name ?? 'Uncategorized' }}
                        </span>
                        <Link
                            :href="show(book.id)"
                            class="mt-2 line-clamp-3 text-base leading-snug font-semibold tracking-tight group-hover:underline"
                        >
                            {{ book.title }}
                        </Link>
                        <p
                            class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                        >
                            {{ book.author }}
                        </p>

                        <div
                            class="mt-auto flex flex-col gap-1.5 pt-3 text-xs text-muted-foreground"
                        >
                            <span v-if="book.publication_year">
                                Published {{ book.publication_year }}
                            </span>
                            <span
                                v-if="
                                    book.reviews_count &&
                                    book.reviews_avg_rating
                                "
                                class="inline-flex items-center gap-1"
                            >
                                <Star
                                    class="size-3.5 fill-[#D9A441] text-[#D9A441]"
                                />
                                <span class="font-medium text-foreground">
                                    {{
                                        Number(book.reviews_avg_rating).toFixed(
                                            1,
                                        )
                                    }}
                                </span>
                                <span>({{ book.reviews_count }} reviews)</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="flex items-center justify-between gap-3 border-t bg-background/70 px-4 py-3"
                >
                    <div class="flex min-w-0 items-center gap-2 text-xs">
                        <span
                            class="size-2 shrink-0 rounded-full"
                            :class="
                                (book.available_copies_count ?? 0) > 0
                                    ? 'bg-[#6F8B4E]'
                                    : 'bg-[#C46A56]'
                            "
                        />
                        <span class="truncate text-muted-foreground">
                            {{
                                (book.available_copies_count ?? 0) > 0
                                    ? `${book.available_copies_count} available`
                                    : 'Currently unavailable'
                            }}
                        </span>
                    </div>
                    <Button
                        size="sm"
                        class="shrink-0 gap-2"
                        :disabled="processingBookId !== null"
                        @click="requestBook(book)"
                    >
                        {{
                            processingBookId === book.id
                                ? 'Working…'
                                : (book.available_copies_count ?? 0) > 0
                                  ? 'Borrow'
                                  : 'Reserve'
                        }}
                        <ArrowRight class="size-3.5" />
                    </Button>
                </div>
            </article>
        </div>
    </section>
</template>
