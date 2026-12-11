<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    status?: string | null;
    label?: string | null;
    class?: string;
}>();

const tones: Record<string, string> = {
    available: 'bg-[#D2D8B3] text-[#33401f]',
    approved: 'bg-[#D2D8B3] text-[#33401f]',
    returned: 'bg-[#D2D8B3] text-[#33401f]',
    fulfilled: 'bg-[#D2D8B3] text-[#33401f]',
    paid: 'bg-[#D2D8B3] text-[#33401f]',
    ready: 'bg-[#D2D8B3] text-[#33401f]',
    active: 'bg-[#D2D8B3] text-[#33401f]',
    good: 'bg-[#D2D8B3] text-[#33401f]',
    new: 'bg-[#D2D8B3] text-[#33401f]',
    borrowed: 'bg-[#D4AA7D] text-[#3f2c16]',
    pending: 'bg-[#EFD09E] text-[#5c4310]',
    reserved: 'bg-[#EFD09E] text-[#5c4310]',
    unpaid: 'bg-[#EFD09E] text-[#5c4310]',
    overdue: 'bg-[#C46A56] text-white',
    rejected: 'bg-[#C46A56] text-white',
    lost: 'bg-[#C46A56] text-white',
    damaged: 'bg-[#C46A56] text-white',
    inactive: 'bg-[#C46A56] text-white',
    expired: 'bg-[#C46A56] text-white',
    cancelled: 'bg-muted text-muted-foreground',
    waived: 'bg-muted text-muted-foreground',
    maintenance: 'bg-muted text-muted-foreground',
    fair: 'bg-[#EFD09E] text-[#5c4310]',
};

const tone = computed(
    () => tones[props.status ?? ''] ?? 'bg-muted text-muted-foreground',
);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex w-fit shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                tone,
                props.class,
            )
        "
    >
        {{ label ?? status }}
    </span>
</template>
