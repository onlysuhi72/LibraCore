<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ShieldAlert } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
</script>

<template>
    <Head title="Access denied" />

    <div class="flex min-h-[60vh] items-center justify-center px-6 py-12">
        <div class="w-full max-w-lg text-center">
            <div
                class="mx-auto flex size-16 items-center justify-center rounded-full bg-[#D4AA7D]/20 text-[#8a6234]"
            >
                <ShieldAlert class="size-8" aria-hidden="true" />
            </div>

            <p
                class="mt-6 text-sm font-semibold tracking-[0.2em] text-[#8a6234] uppercase"
            >
                Error 403
            </p>
            <h1
                class="mt-3 text-3xl font-semibold tracking-tight text-[#272727]"
            >
                Administrator access is required
            </h1>
            <p class="mt-4 text-base leading-7 text-[#6b675f]">
                You do not have permission to view this page. Go back to your
                borrower dashboard to continue using the library.
            </p>

            <Button
                as-child
                class="mt-8 bg-[#272727] text-white hover:bg-[#3b3b3b]"
            >
                <Link :href="dashboard()">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Back to dashboard
                </Link>
            </Button>
        </div>
    </div>
</template>
