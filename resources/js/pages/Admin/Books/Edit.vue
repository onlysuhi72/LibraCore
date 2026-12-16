<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import BookForm from '@/components/library/BookForm.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import {
    edit as editBook,
    index as booksIndex,
    show as showBook,
    update as updateBook,
} from '@/routes/admin/books';
import type { Book, Category } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Books', href: booksIndex() },
            { title: 'Edit book' },
        ],
    },
});

const props = defineProps<{
    book: Book;
    categories: Category[];
}>();

usePoll(5_000, { only: ['categories'] });
</script>

<template>
    <Head :title="`Edit ${book.title}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            :title="`Edit ${book.title}`"
            description="Update the catalog information for this title."
        />

        <Card>
            <CardContent class="pt-6">
                <BookForm
                    :categories="categories"
                    :book="book"
                    :action="updateBook.url(book.id)"
                    method="put"
                    submit-label="Save changes"
                >
                    <template #cancel>
                        <Button variant="ghost" as-child>
                            <Link :href="showBook(props.book.id)">Cancel</Link>
                        </Button>
                    </template>
                </BookForm>
            </CardContent>
        </Card>
    </div>
</template>
