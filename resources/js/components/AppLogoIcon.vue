<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <img
        src="/images/libracore-logo.png"
        alt="LibraCore"
        class="object-contain"
        :class="className"
        v-bind="$attrs"
    />
</template>
