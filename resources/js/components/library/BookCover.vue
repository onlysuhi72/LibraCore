<script setup lang="ts">
import { BookOpen } from '@lucide/vue';
import { cn } from '@/lib/utils';

withDefaults(
    defineProps<{
        src?: string | null;
        title: string;
        class?: string;
    }>(),
    {
        src: null,
    },
);
</script>

<template>
    <div
        :class="
            cn(
                'relative flex shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-[#EFEDE6] dark:bg-[#2E2E2C]',
                $props.class,
            )
        "
    >
        <img
            v-if="src"
            :src="src"
            :alt="title"
            class="h-full w-full object-cover"
            loading="lazy"
        />
        <div
            v-else
            class="flex h-full w-full flex-col items-center justify-center gap-1 bg-gradient-to-br from-[#EFD09E] via-[#D2D8B3] to-[#90A9B7] p-2 text-center"
        >
            <BookOpen class="size-6 text-[#272727]/70" />
            <span
                class="line-clamp-2 text-[10px] leading-tight font-medium text-[#272727]/70"
            >
                {{ title }}
            </span>
        </div>
    </div>
</template>
