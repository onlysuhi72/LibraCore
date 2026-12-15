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
import { resend, verify } from '@/routes/email-verification';

defineProps<{
    email: string;
    status?: string;
}>();

defineOptions({
    layout: {
        title: 'Verify your email',
        description: 'Enter the verification code sent to your email address',
    },
});
</script>

<template>
    <Head title="Verify your email" />

    <div class="flex flex-col gap-6">
        <div class="text-center text-sm text-muted-foreground">
            We sent a six-digit verification code to
            <span class="font-medium text-foreground">{{ email }}</span>. The
            code expires in 10 minutes.
        </div>

        <div
            v-if="status"
            class="flex items-start gap-3 rounded-xl border border-[#D2D8B3] bg-[#D2D8B3]/25 p-4 text-left shadow-sm dark:border-[#5c6b3a]/50 dark:bg-[#5c6b3a]/15"
            role="status"
            aria-live="polite"
        >
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#D2D8B3] text-[#33401f] dark:bg-[#5c6b3a]/40 dark:text-[#D2D8B3]"
            >
                <CheckCircle2 class="size-5" />
            </span>
            <p
                class="text-sm leading-relaxed text-[#5c6b3a] dark:text-[#D2D8B3]"
            >
                {{ status }}
            </p>
        </div>

        <Form
            v-bind="verify.form()"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-4"
        >
            <div class="grid gap-2">
                <Label for="code">Verification code</Label>
                <Input
                    id="code"
                    name="code"
                    type="text"
                    required
                    autofocus
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    placeholder="000000"
                />
                <InputError :message="errors.code" />
            </div>

            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Verify email
            </Button>
        </Form>

        <Form
            v-bind="resend.form()"
            v-slot="{ processing }"
            class="flex flex-col gap-3"
        >
            <Button
                type="submit"
                variant="outline"
                class="w-full"
                :disabled="processing"
            >
                <Spinner v-if="processing" />
                Send a new code
            </Button>
        </Form>

        <div class="text-center text-sm text-muted-foreground">
            Already verified?
            <TextLink :href="login()" class="underline underline-offset-4">
                Log in
            </TextLink>
        </div>
    </div>
</template>
