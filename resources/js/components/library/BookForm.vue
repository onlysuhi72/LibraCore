<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import BookCover from '@/components/library/BookCover.vue';
import Field from '@/components/library/Field.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Book, Category } from '@/types';

const props = withDefaults(
    defineProps<{
        categories: Category[];
        action: string;
        method?: 'post' | 'put';
        book?: Book | null;
        submitLabel?: string;
    }>(),
    {
        method: 'post',
        book: null,
        submitLabel: 'Save book',
    },
);

const form = useForm({
    title: props.book?.title ?? '',
    isbn: props.book?.isbn ?? '',
    author: props.book?.author ?? '',
    category_id: props.book?.category_id
        ? String(props.book.category_id)
        : 'none',
    publisher: props.book?.publisher ?? '',
    publication_year: props.book?.publication_year
        ? String(props.book.publication_year)
        : '',
    description: props.book?.description ?? '',
    cover_image: null as File | null,
});

const preview = computed(() =>
    form.cover_image
        ? URL.createObjectURL(form.cover_image)
        : (props.book?.cover_url ?? null),
);

function onCoverChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.cover_image = input.files?.[0] ?? null;
}

function submit(): void {
    const options = { forceFormData: true, preserveScroll: true } as const;

    form.category_id = form.category_id === 'none' ? '' : form.category_id;

    if (props.method === 'put') {
        form.put(props.action, options);
    } else {
        form.post(props.action, options);
    }
}
</script>

<template>
    <form class="grid gap-6 lg:grid-cols-[180px_1fr]" @submit.prevent="submit">
        <div class="space-y-3">
            <BookCover
                :src="preview"
                :title="form.title || 'Book cover'"
                class="aspect-[2/3] w-full"
            />
            <div class="grid gap-1.5">
                <label
                    for="cover_image"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Cover image
                </label>
                <Input
                    id="cover_image"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="peer sr-only"
                    @change="onCoverChange"
                />
                <label
                    for="cover_image"
                    class="flex min-h-10 cursor-pointer flex-col justify-center gap-0.5 rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs transition duration-200 peer-focus-visible:border-ring peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50 hover:-translate-y-0.5 hover:border-ring hover:bg-muted/50 hover:shadow-md active:translate-y-0"
                >
                    <span class="font-medium">Choose image</span>
                    <span class="text-xs break-all text-muted-foreground">
                        {{ form.cover_image?.name ?? 'No file selected' }}
                    </span>
                </label>
                <p class="text-[11px] text-muted-foreground">
                    JPG, PNG or WebP up to 4 MB.
                </p>
                <p
                    v-if="form.errors.cover_image"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.cover_image }}
                </p>
            </div>
        </div>

        <div class="grid gap-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <Field label="Title" for="title" :error="form.errors.title">
                    <Input
                        id="title"
                        v-model="form.title"
                        required
                        placeholder="Book title"
                    />
                </Field>

                <Field label="ISBN" for="isbn" :error="form.errors.isbn">
                    <Input
                        id="isbn"
                        v-model="form.isbn"
                        required
                        placeholder="978-0-00-000000-0"
                    />
                </Field>

                <Field label="Author" for="author" :error="form.errors.author">
                    <Input
                        id="author"
                        v-model="form.author"
                        required
                        placeholder="Author name"
                    />
                </Field>

                <Field
                    label="Category"
                    for="category_id"
                    :error="form.errors.category_id"
                >
                    <Select v-model="form.category_id">
                        <SelectTrigger id="category_id" class="w-full">
                            <SelectValue placeholder="Uncategorized" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">Uncategorized</SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </Field>

                <Field
                    label="Publisher"
                    for="publisher"
                    :error="form.errors.publisher"
                >
                    <Input
                        id="publisher"
                        v-model="form.publisher"
                        placeholder="Publisher"
                    />
                </Field>

                <Field
                    label="Publication year"
                    for="publication_year"
                    :error="form.errors.publication_year"
                >
                    <Input
                        id="publication_year"
                        v-model="form.publication_year"
                        type="number"
                        min="1000"
                        :max="new Date().getFullYear() + 1"
                        placeholder="2024"
                    />
                </Field>
            </div>

            <Field
                label="Description"
                for="description"
                :error="form.errors.description"
                hint="A short summary shown on the book detail page."
            >
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="5"
                    class="min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    placeholder="What is this book about?"
                />
            </Field>

            <div class="flex items-center gap-3">
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Saving…' : submitLabel }}
                </Button>
                <slot name="cancel" />
            </div>
        </div>
    </form>
</template>
