<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginator } from '@/types';

defineProps<{
    paginator: Pick<Paginator<unknown>, 'links' | 'from' | 'to' | 'total'>;
}>();
</script>

<template>
    <div
        v-if="paginator.total > 0"
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-sm text-muted-foreground">
            Showing
            <span class="font-medium text-foreground">{{
                paginator.from
            }}</span>
            to
            <span class="font-medium text-foreground">{{ paginator.to }}</span>
            of
            <span class="font-medium text-foreground">{{
                paginator.total
            }}</span>
            results
        </p>

        <div class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in paginator.links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-sm transition-colors"
                    :class="
                        link.active
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'hover:bg-accent hover:text-accent-foreground'
                    "
                >
                    <span v-html="link.label" />
                </Link>
                <span
                    v-else
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-sm text-muted-foreground opacity-50"
                >
                    <span v-html="link.label" />
                </span>
            </template>
        </div>
    </div>
</template>
