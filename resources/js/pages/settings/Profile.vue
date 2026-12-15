<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const phone = computed(() => (user.value.phone as string | null) ?? '');
const address = computed(() => (user.value.address as string | null) ?? '');
const membershipCode = computed(
    () => (user.value.membership_code as string | null) ?? null,
);
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="space-y-6">
        <Card>
            <CardHeader class="border-b">
                <CardTitle>Profile information</CardTitle>
                <CardDescription>
                    Keep your contact details up to date.
                </CardDescription>
            </CardHeader>
            <CardContent class="pt-6">
                <Form
                    v-bind="ProfileController.update.form()"
                    class="grid gap-5 sm:grid-cols-2"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="user.name"
                            required
                            autocomplete="name"
                            placeholder="Full name"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            :default-value="user.email"
                            required
                            autocomplete="username"
                            placeholder="Email address"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div v-if="membershipCode" class="grid gap-2 sm:col-span-2">
                        <Label>Membership ID</Label>
                        <p
                            class="rounded-lg border bg-muted/30 px-3 py-2.5 text-sm font-medium"
                        >
                            {{ membershipCode }}
                        </p>
                    </div>

                    <div class="grid gap-2">
                        <Label for="phone">Phone number</Label>
                        <Input
                            id="phone"
                            name="phone"
                            :default-value="phone"
                            autocomplete="tel"
                            placeholder="Phone number"
                        />
                        <InputError :message="errors.phone" />
                    </div>

                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="address">Address</Label>
                        <textarea
                            id="address"
                            name="address"
                            rows="3"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            placeholder="Mailing address"
                            :value="address"
                        />
                        <InputError :message="errors.address" />
                    </div>

                    <div class="flex justify-end sm:col-span-2">
                        <Button
                            :disabled="processing"
                            data-test="update-profile-button"
                        >
                            Save changes
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>

        <DeleteUser />
    </div>
</template>
