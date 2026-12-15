<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { BookOpen, Save, Wallet } from '@lucide/vue';
import Field from '@/components/library/Field.vue';
import PageHeader from '@/components/library/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import {
    edit as settingsEdit,
    update as settingsUpdate,
} from '@/routes/admin/settings';
import type { LibrarySettings } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Settings', href: settingsEdit() },
        ],
    },
});

const props = defineProps<{
    settings: LibrarySettings;
}>();

const form = useForm({
    borrowing_limit: props.settings.borrowing_limit,
    borrowing_period_days: props.settings.borrowing_period_days,
    max_renewals: props.settings.max_renewals,
    fine_per_day: props.settings.fine_per_day,
    grace_period_days: props.settings.grace_period_days,
});

function submit(): void {
    form.put(settingsUpdate.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="Library settings" />

    <div class="flex flex-1 flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Library settings"
            description="Manage the borrowing and fine rules used across your library."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <div class="grid gap-6 xl:grid-cols-2">
                <Card>
                    <CardHeader class="border-b">
                        <div class="flex items-start gap-3">
                            <div
                                class="rounded-lg bg-primary/10 p-2 text-primary"
                            >
                                <BookOpen class="size-5" />
                            </div>
                            <div class="space-y-1">
                                <CardTitle>Borrowing policy</CardTitle>
                                <CardDescription>
                                    Set loan limits and renewal rules for
                                    borrowers.
                                </CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent class="grid gap-5 pt-6">
                        <Field
                            label="Borrowing limit"
                            for="borrowing_limit"
                            :error="form.errors.borrowing_limit"
                            hint="Maximum active loans per borrower."
                        >
                            <Input
                                id="borrowing_limit"
                                v-model="form.borrowing_limit"
                                type="number"
                                min="1"
                                max="50"
                                required
                            />
                        </Field>

                        <Field
                            label="Loan period (days)"
                            for="borrowing_period_days"
                            :error="form.errors.borrowing_period_days"
                            hint="Days from approval to due date."
                        >
                            <Input
                                id="borrowing_period_days"
                                v-model="form.borrowing_period_days"
                                type="number"
                                min="1"
                                max="365"
                                required
                            />
                        </Field>

                        <Field
                            label="Maximum renewals"
                            for="max_renewals"
                            :error="form.errors.max_renewals"
                            hint="How many times a loan can be renewed."
                        >
                            <Input
                                id="max_renewals"
                                v-model="form.max_renewals"
                                type="number"
                                min="0"
                                max="10"
                                required
                            />
                        </Field>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b">
                        <div class="flex items-start gap-3">
                            <div
                                class="rounded-lg bg-primary/10 p-2 text-primary"
                            >
                                <Wallet class="size-5" />
                            </div>
                            <div class="space-y-1">
                                <CardTitle>Fines</CardTitle>
                                <CardDescription>
                                    Define when overdue fines begin and how much
                                    they cost.
                                </CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent class="grid gap-5 pt-6">
                        <Field
                            label="Fine per day"
                            for="fine_per_day"
                            :error="form.errors.fine_per_day"
                            hint="Charged for each day past the due date."
                        >
                            <Input
                                id="fine_per_day"
                                v-model="form.fine_per_day"
                                type="number"
                                min="0"
                                step="0.01"
                                required
                            />
                        </Field>

                        <Field
                            label="Grace period (days)"
                            for="grace_period_days"
                            :error="form.errors.grace_period_days"
                            hint="Days allowed after the due date before fines apply."
                        >
                            <Input
                                id="grace_period_days"
                                v-model="form.grace_period_days"
                                type="number"
                                min="0"
                                max="30"
                                required
                            />
                        </Field>
                    </CardContent>
                </Card>
            </div>

            <div
                class="flex flex-col gap-4 rounded-xl border bg-muted/30 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-muted-foreground">
                    These rules are used for future borrowing activity.
                </p>
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4" />
                    {{ form.processing ? 'Saving…' : 'Save settings' }}
                </Button>
            </div>
        </form>
    </div>
</template>
