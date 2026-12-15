<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'Log in to your account',
        description: 'Enter your email and password below to log in',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        class="mb-5 flex items-start gap-3 rounded-xl border border-[#D2D8B3] bg-[#D2D8B3]/25 p-4 text-left shadow-sm dark:border-[#5c6b3a]/50 dark:bg-[#5c6b3a]/15"
        role="status"
        aria-live="polite"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#D2D8B3] text-[#33401f] dark:bg-[#5c6b3a]/40 dark:text-[#D2D8B3]"
        >
            <CheckCircle2 class="size-5" />
        </span>
        <div class="min-w-0">
            <p class="font-semibold">Success</p>
            <p
                class="mt-0.5 text-sm leading-relaxed text-[#5c6b3a] dark:text-[#D2D8B3]"
            >
                {{ status }}
            </p>
        </div>
    </div>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="4"
                    >
                        Forgot your password?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Password"
                />
                <InputError :message="errors.password" />
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :tabindex="3"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Log in
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Don't have an account?
            <TextLink :href="register()" :tabindex="4">Sign up</TextLink>
        </div>

        <div class="mt-2 flex justify-center border-t border-border/60 pt-4">
            <img
                src="/images/magellan-logo.png"
                alt="Magellan"
                class="h-auto w-48 max-w-full bg-transparent object-contain"
            />
        </div>
    </Form>
</template>
