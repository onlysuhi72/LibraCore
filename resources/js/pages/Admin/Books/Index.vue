<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BookOpen, Plus, Search, SlidersHorizontal } from '@lucide/vue';
import { reactive } from 'vue';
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
    };
}>();

const filters = reactive({
    search: props.filters.search ?? '',
    category: props.filters.category ? String(props.filters.category) : 'all',
    availability: props.filters.availability ?? 'all',
});

function applyFilters(): void {
    router.get(
        booksIndex.url(),
        {
            search: filters.search || undefined,
            category: filters.category === 'all' ? undefined : filters.category,
            availability:
                filters.availability === 'all'
                    ? undefined
                    : filters.availability,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    filters.search = '';
    filters.category = 'all';
    filters.availability = 'all';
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
                    Filters
                </CardTitle>
            </CardHeader>
            <CardContent class="pt-4">
                <form
                    class="grid gap-3 md:grid-cols-[1fr_200px_180px_auto]"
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

                    <Select
                        v-model="filters.category"
                        @update:model-value="applyFilters"
                    >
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

                    <Select
                        v-model="filters.availability"
                        @update:model-value="applyFilters"
                    >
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

                    <div class="flex gap-2">
                        <Button type="submit">Apply</Button>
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
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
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

            <Pagination :paginator="books" />
        </template>
    </div>
</template>
