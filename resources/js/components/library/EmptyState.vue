<script setup lang="ts">
import type { Component } from 'vue';
import { Inbox } from '@lucide/vue';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: Component;
    }>(),
    {
        icon: () => Inbox,
    },
);
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed px-6 py-14 text-center">
        <div class="bg-muted text-muted-foreground flex size-12 items-center justify-center rounded-full">
            <component :is="icon" class="size-6" />
        </div>
        <div class="space-y-1">
            <p class="font-medium">{{ title }}</p>
            <p v-if="description" class="text-muted-foreground mx-auto max-w-sm text-sm">
                {{ description }}
            </p>
        </div>
        <slot name="action" />
    </div>
</template>
