<script setup lang="ts">
import { Label } from '@/components/ui/label';

defineProps<{
    label: string;
    for?: string;
    error?: string;
    hint?: string;
}>();
</script>

<template>
    <div class="grid gap-2">
        <Label :for="$props.for">{{ label }}</Label>
        <slot />
        <p v-if="hint && !error" class="text-xs text-muted-foreground">
            {{ hint }}
        </p>
        <p v-if="error" class="text-xs text-destructive">{{ error }}</p>
    </div>
</template>
