<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { home } from '@/routes';

const props = defineProps<{
    title?: string;
    description?: string;
}>();

const largeLogoPages = [
    'Log in to your account',
    'Create an account',
    'Forgot password',
    'Reset password',
    'Verify your email',
    'Confirm password',
    'Authentication code',
    'Recovery code',
];

const hasLargeLogo = computed<boolean>(() =>
    largeLogoPages.includes(props.title ?? ''),
);

const hasMagellanLogo = computed<boolean>(() =>
    [
        'Log in to your account',
        'Create an account',
        'Forgot password',
        'Reset password',
    ].includes(props.title ?? ''),
);
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <div class="absolute top-4 right-4">
            <ThemeToggle />
        </div>
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <div
                            class="mb-1 flex items-center justify-center rounded-md"
                            :class="hasLargeLogo ? 'size-17' : 'size-9'"
                        >
                            <AppLogoIcon
                                class="size-full fill-current text-[var(--foreground)] dark:text-white"
                            />
                        </div>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
            <div
                v-if="hasMagellanLogo"
                class="mt-8 flex justify-center border-t border-border/60 pt-6"
            >
                <img
                    src="/images/magellan-logo.png"
                    alt="Magellan"
                    class="h-auto w-56 max-w-full object-contain dark:hidden"
                    loading="lazy"
                />
                <img
                    src="/images/magellan-logo-white.png"
                    alt="Magellan"
                    class="hidden h-auto w-56 max-w-full object-contain dark:block"
                    loading="lazy"
                />
            </div>
        </div>
    </div>
</template>
