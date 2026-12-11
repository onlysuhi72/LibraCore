<script setup lang="ts">
import type { Component } from 'vue';

const props = withDefaults(
    defineProps<{
        title: string;
        value: string | number;
        description?: string;
        icon?: Component;
        tone?: 'tan' | 'sage' | 'cream' | 'blue' | 'dark';
    }>(),
    {
        tone: 'tan',
    },
);

const tones: Record<string, string> = {
    tan: 'bg-[#D4AA7D]/20 text-[#8a6234] dark:text-[#D4AA7D]',
    sage: 'bg-[#D2D8B3]/40 text-[#5c6b3a] dark:text-[#D2D8B3]',
    cream: 'bg-[#EFD09E]/40 text-[#8a6a24] dark:text-[#EFD09E]',
    blue: 'bg-[#90A9B7]/25 text-[#4b6674] dark:text-[#90A9B7]',
    dark: 'bg-[#272727]/10 text-[#272727] dark:bg-white/10 dark:text-white',
};
</script>

<template>
    <div
        class="flex items-center gap-4 rounded-xl border bg-card p-4 shadow-sm"
    >
        <div
            v-if="icon"
            :class="[
                'flex size-11 shrink-0 items-center justify-center rounded-lg',
                tones[props.tone],
            ]"
        >
            <component :is="icon" class="size-5" />
        </div>
        <div class="min-w-0">
            <p
                class="truncate text-xs font-medium tracking-wide text-muted-foreground uppercase"
            >
                {{ title }}
            </p>
            <p class="mt-1 text-2xl leading-none font-semibold tracking-tight">
                {{ value }}
            </p>
            <p
                v-if="description"
                class="mt-1 truncate text-xs text-muted-foreground"
            >
                {{ description }}
            </p>
        </div>
    </div>
</template>
