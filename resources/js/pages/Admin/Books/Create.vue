<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import BookForm from '@/components/library/BookForm.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import {
    create as createBook,
    index as booksIndex,
    store as storeBook,
} from '@/routes/admin/books';
import type { Category } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Books', href: booksIndex() },
            { title: 'Add book', href: createBook() },
        ],
    },
});

defineProps<{
    categories: Category[];
}>();

usePoll(5_000, { only: ['categories'] });
</script>

<template>
    <Head title="Add book" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Add a book"
            description="Register a new title in the catalog. You can add physical copies afterwards."
        />

        <Card>
            <CardContent class="pt-6">
                <BookForm
                    :categories="categories"
                    :action="storeBook.url()"
                    method="post"
                >
                    <template #cancel>
                        <Button variant="ghost" as-child>
                            <Link :href="booksIndex()">Cancel</Link>
                        </Button>
                    </template>
                </BookForm>
            </CardContent>
        </Card>
    </div>
</template>
