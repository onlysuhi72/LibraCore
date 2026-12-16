<script setup lang="ts">
import { Head, router, useForm, usePoll } from '@inertiajs/vue3';
import { Pencil, Plus, Tags, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/library/ConfirmDialog.vue';
import EmptyState from '@/components/library/EmptyState.vue';
import Field from '@/components/library/Field.vue';
import PageHeader from '@/components/library/PageHeader.vue';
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
import { dashboard } from '@/routes';
import {
    destroy as destroyCategory,
    index as categoriesIndex,
    store as storeCategory,
    update as updateCategory,
} from '@/routes/admin/categories';
import type { Category } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Categories', href: categoriesIndex() },
        ],
    },
});

defineProps<{
    categories: Category[];
}>();

usePoll(5_000, { only: ['categories'] });

const dialogOpen = ref(false);
const editing = ref<Category | null>(null);
const categoryToDelete = ref<Category | null>(null);

const form = useForm({
    name: '',
    description: '',
});

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(category: Category): void {
    editing.value = category;
    form.clearErrors();
    form.name = category.name;
    form.description = category.description ?? '';
    dialogOpen.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            form.reset();
            editing.value = null;
        },
    };

    if (editing.value) {
        form.patch(updateCategory.url(editing.value.id), options);
    } else {
        form.post(storeCategory.url(), options);
    }
}

function deleteCategory(): void {
    if (!categoryToDelete.value) {
        return;
    }

    router.delete(destroyCategory.url(categoryToDelete.value.id), {
        preserveScroll: true,
        onFinish: () => {
            categoryToDelete.value = null;
        },
    });
}
</script>

<template>
    <Head title="Categories" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Categories & genres"
            description="Organize the catalog into browsable collections."
        >
            <template #actions>
                <Button @click="openCreate">
                    <Plus class="size-4" />
                    Add category
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardHeader>
                <CardTitle>All categories</CardTitle>
                <CardDescription>
                    {{ categories.length }} categor{{
                        categories.length === 1 ? 'y' : 'ies'
                    }}
                    in the catalog.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <EmptyState
                    v-if="categories.length === 0"
                    title="No categories yet"
                    description="Create categories such as Fiction, Science, or History to organize your books."
                    :icon="Tags"
                >
                    <template #action>
                        <Button size="sm" @click="openCreate"
                            >Add category</Button
                        >
                    </template>
                </EmptyState>

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-sm">
                        <thead
                            class="text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="pb-2 font-medium">Name</th>
                                <th class="pb-2 font-medium">Description</th>
                                <th class="pb-2 text-center font-medium">
                                    Books
                                </th>
                                <th class="pb-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="category in categories"
                                :key="category.id"
                            >
                                <td class="py-3 font-medium">
                                    {{ category.name }}
                                </td>
                                <td class="max-w-md py-3 text-muted-foreground">
                                    {{ category.description || '—' }}
                                </td>
                                <td class="py-3 text-center">
                                    {{ category.books_count ?? 0 }}
                                </td>
                                <td class="py-3">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            @click="openEdit(category)"
                                        >
                                            <Pencil class="size-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            class="text-destructive"
                                            @click="categoryToDelete = category"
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
    </div>

    <Dialog v-model:open="dialogOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{
                    editing ? 'Edit category' : 'Add category'
                }}</DialogTitle>
                <DialogDescription>
                    Categories help borrowers browse and filter the catalog.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <Field label="Name" for="name" :error="form.errors.name">
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="Fiction"
                        required
                    />
                </Field>

                <Field
                    label="Description"
                    for="description"
                    :error="form.errors.description"
                >
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        placeholder="Optional description"
                    />
                </Field>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="dialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ editing ? 'Save changes' : 'Add category' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :model-value="categoryToDelete !== null"
        title="Delete this category?"
        :description="`“${categoryToDelete?.name ?? ''}” will be removed. Books in this category will become uncategorized.`"
        confirm-label="Delete category"
        @update:model-value="categoryToDelete = null"
        @confirm="deleteCategory"
    />
</template>
