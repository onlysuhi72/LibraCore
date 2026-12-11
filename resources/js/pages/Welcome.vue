<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpen,
    CheckCircle2,
    ClipboardList,
    Clock,
    LibraryBig,
    ShieldCheck,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

const features = [
    {
        title: 'Catalog & copies',
        description:
            'Organize titles by category and track every physical copy with its own identifier, shelf, and condition.',
        icon: BookOpen,
        tone: 'bg-[#D4AA7D]/25 text-[#8a6234]',
    },
    {
        title: 'Borrowing workflow',
        description:
            'Review requests, assign available copies, process returns, and handle renewals in one place.',
        icon: ClipboardList,
        tone: 'bg-[#D2D8B3]/50 text-[#5c6b3a]',
    },
    {
        title: 'Reservations & queues',
        description:
            'Let borrowers reserve unavailable titles and get notified automatically when a copy is ready.',
        icon: Clock,
        tone: 'bg-[#EFD09E]/50 text-[#8a6a24]',
    },
    {
        title: 'Fines & reports',
        description:
            'Assess overdue fines, record payments, and export circulation and inventory reports.',
        icon: BarChart3,
        tone: 'bg-[#90A9B7]/30 text-[#4b6674]',
    },
];

const highlights = [
    'Automatic availability tracking',
    'Configurable loan periods and fine rules',
    'Role-based access for staff and borrowers',
];
</script>

<template>
    <Head title="LibraCore" />

    <div class="min-h-screen bg-[#f7f5f0] text-[#272727]">
        <header
            class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-6 py-6"
        >
            <div class="flex items-center gap-3">
                <div
                    class="flex size-10 items-center justify-center rounded-xl bg-[#272727] text-[#EFD09E]"
                >
                    <AppLogoIcon class="size-6 fill-current" />
                </div>
                <div class="leading-tight">
                    <p class="text-lg font-semibold tracking-tight">
                        LibraCore
                    </p>
                    <p class="text-xs text-[#6b675f]">
                        Library Management System
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Button variant="ghost" as-child>
                    <Link :href="login()">Sign in</Link>
                </Button>
                <Button as-child>
                    <Link :href="register()">Create account</Link>
                </Button>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl px-6 pb-16">
            <section
                class="grid items-center gap-12 py-12 lg:grid-cols-[1.05fr_0.95fr] lg:py-20"
            >
                <div>
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-[#D4AA7D]/50 bg-[#D4AA7D]/15 px-3 py-1 text-xs font-medium text-[#8a6234]"
                    >
                        <LibraryBig class="size-3.5" />
                        Modern library circulation
                    </span>

                    <h1
                        class="mt-5 text-4xl leading-[1.08] font-semibold tracking-tight sm:text-5xl"
                    >
                        Your library, organized from shelf to reader.
                    </h1>

                    <p
                        class="mt-5 max-w-xl text-base leading-relaxed text-[#6b675f] sm:text-lg"
                    >
                        LibraCore brings the catalog, physical copies, borrowing
                        requests, reservations, fines, and reporting together in
                        one clean workspace for librarians and borrowers.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <Button size="lg" as-child>
                            <Link :href="register()"
                                >Borrow your first book</Link
                            >
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <Link :href="login()">Staff sign in</Link>
                        </Button>
                    </div>

                    <ul class="mt-8 grid gap-2 text-sm text-[#6b675f]">
                        <li
                            v-for="highlight in highlights"
                            :key="highlight"
                            class="flex items-center gap-2"
                        >
                            <CheckCircle2
                                class="size-4 shrink-0 text-[#5c6b3a]"
                            />
                            {{ highlight }}
                        </li>
                    </ul>
                </div>

                <div class="relative">
                    <div
                        class="absolute -top-6 -right-4 size-28 rounded-full bg-[#D2D8B3]/70 blur-2xl"
                    />
                    <div
                        class="absolute -bottom-8 -left-6 size-32 rounded-full bg-[#90A9B7]/40 blur-2xl"
                    />

                    <div
                        class="relative rounded-2xl border border-[#e3dfd5] bg-white p-5 shadow-xl shadow-[#272727]/5"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold">
                                    Library overview
                                </p>
                                <p class="text-xs text-[#6b675f]">
                                    Today at a glance
                                </p>
                            </div>
                            <span
                                class="rounded-full bg-[#D2D8B3] px-2.5 py-1 text-[11px] font-medium text-[#33401f]"
                            >
                                Live
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-[#EFEDE6] p-4">
                                <p
                                    class="text-xs font-medium tracking-wide text-[#6b675f] uppercase"
                                >
                                    Books on loan
                                </p>
                                <p class="mt-2 text-2xl font-semibold">128</p>
                                <p class="text-xs text-[#6b675f]">
                                    across the collection
                                </p>
                            </div>
                            <div class="rounded-xl bg-[#EFD09E]/40 p-4">
                                <p
                                    class="text-xs font-medium tracking-wide text-[#6b675f] uppercase"
                                >
                                    Pending requests
                                </p>
                                <p class="mt-2 text-2xl font-semibold">9</p>
                                <p class="text-xs text-[#6b675f]">
                                    awaiting review
                                </p>
                            </div>
                            <div class="rounded-xl bg-[#D2D8B3]/50 p-4">
                                <p
                                    class="text-xs font-medium tracking-wide text-[#6b675f] uppercase"
                                >
                                    Available copies
                                </p>
                                <p class="mt-2 text-2xl font-semibold">342</p>
                                <p class="text-xs text-[#6b675f]">
                                    ready to borrow
                                </p>
                            </div>
                            <div class="rounded-xl bg-[#90A9B7]/25 p-4">
                                <p
                                    class="text-xs font-medium tracking-wide text-[#6b675f] uppercase"
                                >
                                    Reservations
                                </p>
                                <p class="mt-2 text-2xl font-semibold">14</p>
                                <p class="text-xs text-[#6b675f]">
                                    in the queue
                                </p>
                            </div>
                        </div>

                        <div
                            class="mt-4 flex items-center gap-3 rounded-xl border border-[#e3dfd5] p-3"
                        >
                            <div
                                class="flex size-9 items-center justify-center rounded-lg bg-[#272727] text-[#EFD09E]"
                            >
                                <ShieldCheck class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    Every copy accounted for
                                </p>
                                <p class="text-xs text-[#6b675f]">
                                    Unique IDs, shelf locations, and
                                    availability updated automatically.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="feature in features"
                    :key="feature.title"
                    class="rounded-xl border border-[#e3dfd5] bg-white p-5 shadow-sm"
                >
                    <div
                        class="flex size-10 items-center justify-center rounded-lg"
                        :class="feature.tone"
                    >
                        <component :is="feature.icon" class="size-5" />
                    </div>
                    <p class="mt-4 font-semibold">{{ feature.title }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-[#6b675f]">
                        {{ feature.description }}
                    </p>
                </div>
            </section>

            <section
                class="mt-14 flex flex-col items-start justify-between gap-6 rounded-2xl bg-[#272727] px-6 py-8 text-[#EFEDE6] sm:flex-row sm:items-center sm:px-10"
            >
                <div>
                    <p class="text-xl font-semibold tracking-tight">
                        Ready to open the shelves?
                    </p>
                    <p class="mt-1 text-sm text-[#EFEDE6]/70">
                        Sign in to manage the library or browse the catalog as a
                        borrower.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        class="bg-[#D4AA7D] text-[#272727] hover:bg-[#EFD09E]"
                        as-child
                    >
                        <Link :href="login()">Sign in</Link>
                    </Button>
                    <Button
                        variant="ghost"
                        class="text-[#EFEDE6] hover:bg-white/10 hover:text-white"
                        as-child
                    >
                        <Link :href="dashboard()">Go to dashboard</Link>
                    </Button>
                </div>
            </section>
        </main>

        <footer class="border-t border-[#e3dfd5]">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-3 px-6 py-6 text-xs text-[#6b675f] sm:flex-row"
            >
                <p>
                    © {{ new Date().getFullYear() }} LibraCore. Library
                    management made simple.
                </p>
                <div class="flex items-center gap-2">
                    <span class="size-2.5 rounded-full bg-[#272727]" />
                    <span class="size-2.5 rounded-full bg-[#D4AA7D]" />
                    <span class="size-2.5 rounded-full bg-[#EFD09E]" />
                    <span class="size-2.5 rounded-full bg-[#D2D8B3]" />
                    <span class="size-2.5 rounded-full bg-[#90A9B7]" />
                </div>
            </div>
        </footer>
    </div>
</template>
