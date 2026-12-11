<script setup lang="ts">
import { computed } from 'vue';
import type { ChartPoint } from '@/types';

const props = defineProps<{
    data: ChartPoint[];
}>();

const maxValue = computed(() =>
    Math.max(
        1,
        ...props.data.flatMap((point) => [point.borrowed, point.returned]),
    ),
);

function height(value: number): string {
    return `${Math.max(value === 0 ? 0 : 6, (value / maxValue.value) * 100)}%`;
}
</script>

<template>
    <div class="flex h-56 w-full flex-col gap-3">
        <div class="flex items-center gap-4 text-xs">
            <span class="flex items-center gap-1.5">
                <span class="size-2.5 rounded-sm bg-[#D4AA7D]" />
                Borrowed
            </span>
            <span class="flex items-center gap-1.5">
                <span class="size-2.5 rounded-sm bg-[#90A9B7]" />
                Returned
            </span>
        </div>

        <div class="flex flex-1 items-end gap-3 sm:gap-5">
            <div
                v-for="point in data"
                :key="point.label"
                class="flex h-full flex-1 flex-col items-center justify-end gap-2"
            >
                <div class="flex h-full w-full items-end justify-center gap-1">
                    <div
                        class="w-1/3 rounded-t-sm bg-[#D4AA7D] transition-all"
                        :style="{ height: height(point.borrowed) }"
                        :title="`${point.borrowed} borrowed`"
                    />
                    <div
                        class="w-1/3 rounded-t-sm bg-[#90A9B7] transition-all"
                        :style="{ height: height(point.returned) }"
                        :title="`${point.returned} returned`"
                    />
                </div>
                <span class="text-xs text-muted-foreground">{{
                    point.label
                }}</span>
            </div>
        </div>
    </div>
</template>
