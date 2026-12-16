<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, LibraryBig, Printer } from '@lucide/vue';
import { onMounted } from 'vue';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDateTime } from '@/lib/format';

defineProps<{
    fine: {
        id: number;
        amount: string;
        days_late: number;
        paid_at: string | null;
        book_title: string | null;
    };
    borrower: {
        name: string;
        email: string;
        membership_code: string | null;
    };
    backUrl: string;
}>();

function printReceipt(): void {
    window.print();
}

onMounted(() => {
    window.setTimeout(printReceipt, 400);
});
</script>

<template>
    <Head title="Payment receipt" />

    <main
        class="min-h-screen bg-[#f7f5f0] px-4 py-8 text-[#272727] print:min-h-0 print:bg-white print:p-0"
    >
        <article
            class="mx-auto max-w-2xl rounded-xl border border-[#e3dfd5] bg-white p-6 text-[#272727] shadow-sm sm:p-10 print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none"
        >
            <div
                class="mb-8 flex items-start justify-between gap-4 border-b pb-6"
            >
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-12 items-center justify-center rounded-xl bg-[#D2D8B3]/50 text-[#57703a] print:border print:border-[#57703a]"
                    >
                        <LibraryBig class="size-6" />
                    </span>
                    <div>
                        <p class="font-semibold tracking-tight">
                            LibraCore Library
                        </p>
                        <p class="text-sm text-[#6b675f]">
                            Fine payment receipt
                        </p>
                    </div>
                </div>
                <div class="text-right">
                    <p
                        class="text-xs font-medium tracking-widest text-[#6b675f] uppercase"
                    >
                        Receipt number
                    </p>
                    <p class="mt-1 font-mono text-sm font-semibold">
                        FINE-{{ fine.id }}
                    </p>
                </div>
            </div>

            <div
                class="mb-8 flex items-center gap-2 rounded-lg border border-[#6F8B4E]/30 bg-[#6F8B4E]/10 px-4 py-3 text-sm font-medium text-[#57703a] print:border-[#6F8B4E]"
            >
                <CheckCircle2 class="size-5 shrink-0" />
                Payment received
                <span class="ml-auto text-xs font-normal">{{
                    formatDateTime(fine.paid_at)
                }}</span>
            </div>

            <section class="grid gap-6 border-b pb-7 sm:grid-cols-2">
                <div class="space-y-1">
                    <h2
                        class="text-xs font-semibold tracking-widest text-[#6b675f] uppercase"
                    >
                        Received from
                    </h2>
                    <p class="font-medium">{{ borrower.name }}</p>
                    <p class="text-sm text-[#6b675f]">{{ borrower.email }}</p>
                    <p class="text-sm text-[#6b675f]">
                        Member ID: {{ borrower.membership_code ?? '—' }}
                    </p>
                </div>
                <div class="space-y-1 sm:text-right">
                    <h2
                        class="text-xs font-semibold tracking-widest text-[#6b675f] uppercase"
                    >
                        Payment details
                    </h2>
                    <p class="text-sm">Fine #{{ fine.id }}</p>
                    <p class="text-sm text-[#6b675f]">
                        {{ fine.days_late }} day{{
                            fine.days_late === 1 ? '' : 's'
                        }}
                        late
                    </p>
                </div>
            </section>

            <section class="py-7">
                <div
                    class="flex items-start justify-between gap-4 border-b pb-4 text-sm"
                >
                    <div>
                        <p class="font-medium">Overdue fine</p>
                        <p class="mt-1 text-[#6b675f]">
                            {{ fine.book_title ?? 'Library book' }}
                        </p>
                    </div>
                    <p class="shrink-0 font-medium">
                        {{ formatCurrency(fine.amount) }}
                    </p>
                </div>
                <div class="flex items-center justify-between gap-4 pt-4">
                    <p class="font-semibold">Total paid</p>
                    <p class="text-xl font-semibold tracking-tight">
                        {{ formatCurrency(fine.amount) }}
                    </p>
                </div>
            </section>

            <p class="border-t pt-5 text-center text-sm text-[#6b675f]">
                Thank you. Please keep this receipt for your records.
            </p>

            <div class="mt-8 flex justify-center gap-3 print:hidden">
                <Button variant="outline" as-child>
                    <Link :href="backUrl">Back to fines</Link>
                </Button>
                <Button @click="printReceipt">
                    <Printer class="size-4" />
                    Print again
                </Button>
            </div>
        </article>
    </main>
</template>

<style>
@page {
    size: A4;
    margin: 16mm;
}

@media print {
    html,
    body {
        background: #fff !important;
        color: #272727 !important;
    }
}
</style>
