<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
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
            description="Configure borrowing limits, loan periods, renewals, and fines."
        />

        <Card class="max-w-3xl">
            <CardHeader>
                <CardTitle>Borrowing policy</CardTitle>
                <CardDescription>
                    These rules apply to every borrowing request and renewal.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    class="grid gap-5 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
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

                    <div class="flex items-end">
                        <Button type="submit" :disabled="form.processing">
                            <Save class="size-4" />
                            {{ form.processing ? 'Saving…' : 'Save settings' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
