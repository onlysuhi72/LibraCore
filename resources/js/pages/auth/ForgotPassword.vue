<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Forgot password',
        description: 'Enter your email to receive a password reset link',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Forgot password" />

    <div
        v-if="status"
        class="mb-5 flex items-center gap-3 rounded-xl border border-[#D2D8B3] bg-[#D2D8B3]/25 p-4 text-left shadow-sm dark:border-[#5c6b3a]/50 dark:bg-[#5c6b3a]/15"
        role="status"
        aria-live="polite"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#D2D8B3] text-[#33401f] dark:bg-[#5c6b3a]/40 dark:text-[#D2D8B3]"
        >
            <CheckCircle2 class="size-5" />
        </span>
        <p class="text-sm leading-relaxed text-[#5c6b3a] dark:text-[#D2D8B3]">
            {{ status }}
        </p>
    </div>

    <div class="space-y-6">
        <Form v-bind="email.form()" v-slot="{ errors, processing }">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="off"
                    v-focus
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="my-6 flex items-center justify-start">
                <Button
                    class="w-full"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    Email password reset link
                </Button>
            </div>
        </Form>

        <div class="space-x-1 text-center text-sm text-muted-foreground">
            <span>Or, return to</span>
            <TextLink :href="login()">log in</TextLink>
        </div>
    </div>
</template>
