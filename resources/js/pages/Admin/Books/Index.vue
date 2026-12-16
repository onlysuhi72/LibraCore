<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import {
    BookOpen,
    LayoutGrid,
    List,
    Plus,
    Search,
    SlidersHorizontal,
} from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import Pagination from '@/components/library/Pagination.vue';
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
import { dashboard } from '@/routes';
import {
    create as createBook,
    edit as editBook,
    index as booksIndex,
    show as showBook,
} from '@/routes/admin/books';
import type { Book, Category, Paginator } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Books', href: booksIndex() },
        ],
    },
});

const props = defineProps<{
    books: Paginator<Book>;
    categories: Category[];
    filters: {
        search: string;
        category: string | null;
        availability: string | null;
        sort: string;
    };
}>();

usePoll(5_000, { only: ['books', 'categories'] });

const filters = reactive({
    search: props.filters.search ?? '',
    category: props.filters.category ? String(props.filters.category) : 'all',
    availability: props.filters.availability ?? 'all',
    sort: props.filters.sort ?? 'title',
});

const appliedFilters = reactive({
    category: filters.category,
    availability: filters.availability,
    sort: filters.sort,
});

type ViewMode = 'grid' | 'list';

const storedView =
    typeof window !== 'undefined'
        ? localStorage.getItem('admin-books-view')
        : null;
const view = ref<ViewMode>(storedView === 'grid' ? 'grid' : 'list');

watch(view, (value) => localStorage.setItem('admin-books-view', value));

function searchBooks(): void {
    router.get(
        booksIndex.url(),
        {
            search: filters.search || undefined,
            category:
                appliedFilters.category === 'all'
                    ? undefined
                    : appliedFilters.category,
            availability:
                appliedFilters.availability === 'all'
                    ? undefined
                    : appliedFilters.availability,
            sort:
                appliedFilters.sort === 'title'
                    ? undefined
                    : appliedFilters.sort,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const cancelDebouncedSearch = useDebouncedSearch(
    () => filters.search,
    searchBooks,
);

function applyFilters(): void {
    cancelDebouncedSearch();
    appliedFilters.category = filters.category;
    appliedFilters.availability = filters.availability;
    appliedFilters.sort = filters.sort;

    router.get(
        booksIndex.url(),
        {
            search: filters.search || undefined,
            category: filters.category === 'all' ? undefined : filters.category,
            availability:
                filters.availability === 'all'
                    ? undefined
                    : filters.availability,
            sort: filters.sort === 'title' ? undefined : filters.sort,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters(): void {
    filters.search = '';
    filters.category = 'all';
    filters.availability = 'all';
    filters.sort = 'title';
    applyFilters();
}
</script>

<template>
    <Head title="Books" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Books"
            description="Manage the catalog, physical copies, and availability."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="createBook()">
                        <Plus class="size-4" />
                        Add book
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardHeader class="border-b">
                <CardTitle class="flex items-center gap-2 text-base">
                    <SlidersHorizontal class="size-4" />
                    Find a book
                </CardTitle>
            </CardHeader>
            <CardContent class="pt-4">
                <form
                    class="grid gap-3 lg:grid-cols-[1fr_180px_160px_150px_auto]"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative">
                        <Search
                            class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="filters.search"
                            class="pl-9"
                            placeholder="Search title, author, or ISBN…"
                        />
                    </div>

                    <Select v-model="filters.category">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="All categories" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All categories</SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Select v-model="filters.availability">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="All availability" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all"
                                >All availability</SelectItem
                            >
                            <SelectItem value="available">Available</SelectItem>
                            <SelectItem value="unavailable"
                                >Unavailable</SelectItem
                            >
                        </SelectContent>
                    </Select>

                    <Select v-model="filters.sort">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Sort" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="title">Title A–Z</SelectItem>
                            <SelectItem value="year">Newest first</SelectItem>
                        </SelectContent>
                    </Select>

                    <div class="flex gap-2">
                        <Button type="submit">Search</Button>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="resetFilters"
                            >Reset</Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>

        <EmptyState
            v-if="books.data.length === 0"
            title="No books found"
            description="Add your first book or adjust the filters to see results."
            :icon="BookOpen"
        >
            <template #action>
                <Button size="sm" as-child>
                    <Link :href="createBook()">Add book</Link>
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    {{ books.total }} books found
                </p>
                <div class="flex rounded-lg border p-0.5">
                    <Button
                        type="button"
                        size="icon"
                        class="size-8"
                        :variant="view === 'grid' ? 'secondary' : 'ghost'"
                        aria-label="Grid view"
                        :aria-pressed="view === 'grid'"
                        @click="view = 'grid'"
                    >
                        <LayoutGrid class="size-4" />
                    </Button>
                    <Button
                        type="button"
                        size="icon"
                        class="size-8"
                        :variant="view === 'list' ? 'secondary' : 'ghost'"
                        aria-label="List view"
                        :aria-pressed="view === 'list'"
                        @click="view = 'list'"
                    >
                        <List class="size-4" />
                    </Button>
                </div>
            </div>

            <div
                v-if="view === 'list'"
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
            >
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-sm">
                        <thead
                            class="bg-muted/50 text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3 font-medium">Book</th>
                                <th class="px-4 py-3 font-medium">ISBN</th>
                                <th class="px-4 py-3 font-medium">Category</th>
                                <th class="px-4 py-3 text-center font-medium">
                                    Copies
                                </th>
                                <th class="px-4 py-3 text-center font-medium">
                                    Available
                                </th>
                                <th class="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="book in books.data"
                                :key="book.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <BookCover
                                            :src="book.cover_url"
                                            :title="book.title"
                                            class="h-14 w-10"
                                        />
                                        <div class="min-w-0">
                                            <p class="truncate font-medium">
                                                {{ book.title }}
                                            </p>
                                            <p
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                {{ book.author }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 text-xs text-muted-foreground"
                                >
                                    {{ book.isbn }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full bg-secondary px-2 py-0.5 text-xs text-secondary-foreground"
                                    >
                                        {{
                                            book.category?.name ??
                                            'Uncategorized'
                                        }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ book.copies_count ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="font-medium"
                                        :class="
                                            (book.available_copies_count ?? 0) >
                                            0
                                                ? 'text-[#57703a]'
                                                : 'text-[#B4533F]'
                                        "
                                    >
                                        {{ book.available_copies_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            as-child
                                        >
                                            <Link :href="showBook(book.id)"
                                                >View</Link
                                            >
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            as-child
                                        >
                                            <Link :href="editBook(book.id)"
                                                >Edit</Link
                                            >
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                v-else
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <div
                    v-for="book in books.data"
                    :key="book.id"
                    class="group flex min-w-0 gap-4 rounded-xl border bg-card p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <BookCover
                        :src="book.cover_url"
                        :title="book.title"
                        class="h-32 w-22 shrink-0"
                    />
                    <div class="flex min-w-0 flex-1 flex-col">
                        <Link
                            :href="showBook(book.id)"
                            class="line-clamp-2 font-semibold group-hover:underline"
                        >
                            {{ book.title }}
                        </Link>
                        <p
                            class="mt-0.5 truncate text-sm text-muted-foreground"
                        >
                            {{ book.author }}
                        </p>
                        <p class="mt-1 truncate text-xs text-muted-foreground">
                            {{ book.isbn }}
                        </p>
                        <span
                            class="mt-2 w-fit rounded-full bg-secondary px-2 py-0.5 text-xs text-secondary-foreground"
                        >
                            {{ book.category?.name ?? 'Uncategorized' }}
                        </span>
                        <div
                            class="mt-auto flex flex-wrap items-center gap-2 pt-3 text-xs"
                        >
                            <span class="text-muted-foreground">
                                {{ book.copies_count ?? 0 }} copies
                            </span>
                            <span
                                class="font-medium"
                                :class="
                                    (book.available_copies_count ?? 0) > 0
                                        ? 'text-[#57703a]'
                                        : 'text-[#B4533F]'
                                "
                            >
                                {{ book.available_copies_count ?? 0 }} available
                            </span>
                        </div>
                        <div class="mt-2 flex gap-1">
                            <Button variant="ghost" size="sm" as-child>
                                <Link :href="showBook(book.id)">View</Link>
                            </Button>
                            <Button variant="ghost" size="sm" as-child>
                                <Link :href="editBook(book.id)">Edit</Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <Pagination :paginator="books" />
        </template>
    </div>
</template>
