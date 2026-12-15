<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    BookMarked,
    BookOpen,
    CheckCircle2,
    ClipboardList,
    Clock,
    LibraryBig,
    Search,
    ShieldCheck,
    UserCog,
    Users,
    Mail,
    MapPin,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { dashboard, register, signIn } from '@/routes';

const props = defineProps<{
    overview: {
        booksOnLoan: number;
        pendingRequests: number;
        availableCopies: number;
        reservations: number;
        availabilityPercentage: number;
    };
}>();

usePoll(30_000, { only: ['overview'] });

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

const steps = [
    {
        title: 'Find a book',
        description:
            'Browse the catalog by title, author, and category, and see live availability at a glance.',
        icon: Search,
    },
    {
        title: 'Request or reserve',
        description:
            'Send a borrowing request, and join the queue when every copy is out.',
        icon: BookMarked,
    },
    {
        title: 'Pick up and return',
        description:
            'Staff approve, hand over a specific copy, and track the due date until it comes back.',
        icon: CheckCircle2,
    },
];

const footerLinks = [
    {
        title: 'Product',
        links: [
            { label: 'Features', href: '#features' },
            { label: 'How it works', href: '#how' },
            { label: "Who it's for", href: '#roles' },
        ],
    },
    {
        title: 'Get started',
        links: [
            { label: 'Sign in', href: signIn() },
            { label: 'Create account', href: register() },
            { label: 'Dashboard', href: dashboard() },
        ],
    },
];

const roles = [
    {
        title: 'For librarians',
        icon: UserCog,
        points: [
            'Manage books, categories, and physical copies',
            'Approve requests and process returns',
            'Assess fines and export reports',
        ],
        card: 'bg-[#272727] text-[#EFEDE6]',
        muted: 'text-[#EFEDE6]/70',
        check: 'text-[#EFD09E]',
    },
    {
        title: 'For borrowers',
        icon: Users,
        points: [
            'Browse the catalog and reserve titles',
            'Track borrowings, due dates, and fines',
            'Get notified when a reserved copy is ready',
        ],
        card: 'border border-[#e3dfd5] bg-white',
        muted: 'text-[#6b675f]',
        check: 'text-[#5c6b3a]',
    },
];

function scrollToTop(): void {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Head title="LibraCore" />

    <div
        id="top"
        class="min-h-screen scroll-smooth bg-[#f7f5f0] text-[#272727]"
    >
        <!-- Navbar -->
        <header
            class="sticky top-0 z-50 border-b border-[#e3dfd5]/70 bg-[#f7f5f0]/80 backdrop-blur-md"
        >
            <div
                class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-6 py-4"
            >
                <a
                    href="#top"
                    class="flex items-center gap-3 focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#8a6234]"
                    aria-label="LibraCore, scroll to top"
                    @click.prevent="scrollToTop"
                >
                    <AppLogoIcon class="size-10" />
                    <div class="leading-tight">
                        <p class="text-lg font-semibold tracking-tight">
                            LibraCore
                        </p>
                        <p class="hidden text-xs text-[#6b675f] sm:block">
                            Library Management System
                        </p>
                    </div>
                </a>

                <nav
                    class="hidden items-center gap-6 text-sm text-[#6b675f] md:flex"
                >
                    <a href="#features" class="transition hover:text-[#272727]"
                        >Features</a
                    >
                    <a href="#how" class="transition hover:text-[#272727]"
                        >How it works</a
                    >
                    <a href="#roles" class="transition hover:text-[#272727]"
                        >Who it's for</a
                    >
                </nav>

                <div class="flex items-center gap-2">
                    <Button variant="ghost" as-child>
                        <Link :href="signIn()">Sign in</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="register()">Create account</Link>
                    </Button>
                </div>
            </div>
        </header>

        <main>
            <!-- Hero -->
            <section class="relative overflow-hidden">
                <div
                    class="pointer-events-none absolute inset-0 [background-image:radial-gradient(#d9d4c6_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)] [background-size:22px_22px]"
                />

                <div
                    class="relative mx-auto grid w-full max-w-6xl items-center gap-14 px-6 py-14 lg:grid-cols-[1.05fr_0.95fr] lg:py-24"
                >
                    <div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-[#D4AA7D]/50 bg-[#D4AA7D]/15 px-3 py-1 text-xs font-medium text-[#8a6234]"
                        >
                            <LibraryBig class="size-3.5" />
                            Modern library circulation
                        </span>

                        <h1
                            class="mt-5 text-4xl leading-[1.08] font-semibold tracking-tight sm:text-5xl lg:text-6xl"
                        >
                            Your library, organized from
                            <span class="text-[#8a6234]">shelf to reader.</span>
                        </h1>

                        <p
                            class="mt-5 max-w-xl text-base leading-relaxed text-[#6b675f] sm:text-lg"
                        >
                            LibraCore brings the catalog, physical copies,
                            borrowing requests, reservations, fines, and
                            reporting together in one clean workspace for
                            librarians and borrowers.
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <Button
                                size="lg"
                                class="group shadow-lg shadow-[#272727]/10"
                                as-child
                            >
                                <Link :href="register()">
                                    Borrow your first book
                                    <ArrowRight
                                        class="size-4 transition-transform group-hover:translate-x-0.5"
                                    />
                                </Link>
                            </Button>
                            <Button size="lg" variant="outline" as-child>
                                <Link :href="signIn()">Staff sign in</Link>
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

                    <!-- Dashboard preview -->
                    <div class="relative">
                        <div
                            class="absolute -top-6 -right-4 size-32 rounded-full bg-[#D2D8B3]/70 blur-3xl"
                        />
                        <div
                            class="absolute -bottom-8 -left-6 size-36 rounded-full bg-[#90A9B7]/40 blur-3xl"
                        />

                        <div
                            class="relative rounded-2xl border border-[#e3dfd5] bg-white p-5 shadow-2xl shadow-[#272727]/10 transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#272727]/5 lg:rotate-1"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <div>
                                    <p class="text-sm font-semibold">
                                        Library overview
                                    </p>
                                    <p class="text-xs text-[#6b675f]">
                                        Today at a glance
                                    </p>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#D2D8B3] px-2.5 py-1 text-[11px] font-medium text-[#33401f]"
                                >
                                    <span
                                        class="size-1.5 animate-pulse rounded-full bg-[#5c6b3a]"
                                    />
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
                                    <p class="mt-2 text-2xl font-semibold">
                                        {{ props.overview.booksOnLoan }}
                                    </p>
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
                                    <p class="mt-2 text-2xl font-semibold">
                                        {{ props.overview.pendingRequests }}
                                    </p>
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
                                    <p class="mt-2 text-2xl font-semibold">
                                        {{ props.overview.availableCopies }}
                                    </p>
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
                                    <p class="mt-2 text-2xl font-semibold">
                                        {{ props.overview.reservations }}
                                    </p>
                                    <p class="text-xs text-[#6b675f]">
                                        in the queue
                                    </p>
                                </div>
                            </div>

                            <div
                                class="mt-4 rounded-xl border border-[#e3dfd5] p-3"
                            >
                                <div
                                    class="flex items-center justify-between text-xs"
                                >
                                    <span class="font-medium">
                                        Collection availability
                                    </span>
                                    <span class="text-[#6b675f]"
                                        >{{
                                            props.overview
                                                .availabilityPercentage
                                        }}%</span
                                    >
                                </div>
                                <div
                                    class="mt-2 h-2 overflow-hidden rounded-full bg-[#EFEDE6]"
                                >
                                    <div
                                        class="h-full rounded-full bg-[#5c6b3a] transition-[width] duration-500"
                                        :style="{
                                            width: `${props.overview.availabilityPercentage}%`,
                                        }"
                                    />
                                </div>
                            </div>

                            <div
                                class="mt-3 flex items-center gap-3 rounded-xl border border-[#e3dfd5] p-3"
                            >
                                <div
                                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#272727] text-[#EFD09E]"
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
                </div>
            </section>

            <!-- Features -->
            <section
                id="features"
                class="mx-auto w-full max-w-6xl scroll-mt-24 px-6 py-16"
            >
                <div class="mx-auto max-w-2xl text-center">
                    <p
                        class="text-xs font-semibold tracking-widest text-[#8a6234] uppercase"
                    >
                        Features
                    </p>
                    <h2
                        class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl"
                    >
                        Everything the shelves need
                    </h2>
                    <p class="mt-3 text-[#6b675f]">
                        One system for the whole circulation cycle, from the
                        first catalog entry to the final report.
                    </p>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="group rounded-xl border border-[#e3dfd5] bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#272727]/5"
                    >
                        <div
                            class="flex size-11 items-center justify-center rounded-lg transition-transform group-hover:scale-110"
                            :class="feature.tone"
                        >
                            <component :is="feature.icon" class="size-5" />
                        </div>
                        <p class="mt-4 font-semibold">{{ feature.title }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-[#6b675f]">
                            {{ feature.description }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- How it works -->
            <section id="how" class="scroll-mt-24 bg-[#EFEDE6]/60 py-16">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <div class="mx-auto max-w-2xl text-center">
                        <p
                            class="text-xs font-semibold tracking-widest text-[#8a6234] uppercase"
                        >
                            How it works
                        </p>
                        <h2
                            class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl"
                        >
                            From search to return in three steps
                        </h2>
                    </div>

                    <div class="mt-10 grid gap-6 md:grid-cols-3">
                        <div
                            v-for="(step, index) in steps"
                            :key="step.title"
                            class="group relative rounded-xl border border-[#e3dfd5] bg-white p-6 transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#272727]/5"
                        >
                            <span
                                class="absolute top-4 right-5 text-5xl font-semibold text-[#D4AA7D]/30"
                            >
                                {{ index + 1 }}
                            </span>
                            <div
                                class="flex size-11 items-center justify-center rounded-lg bg-[#272727] text-[#EFD09E] transition-transform group-hover:scale-110"
                            >
                                <component :is="step.icon" class="size-5" />
                            </div>
                            <p class="mt-4 font-semibold">{{ step.title }}</p>
                            <p
                                class="mt-1 text-sm leading-relaxed text-[#6b675f]"
                            >
                                {{ step.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Roles -->
            <section
                id="roles"
                class="mx-auto w-full max-w-6xl scroll-mt-24 px-6 py-16"
            >
                <div class="mx-auto max-w-2xl text-center">
                    <p
                        class="text-xs font-semibold tracking-widest text-[#8a6234] uppercase"
                    >
                        Built for two roles
                    </p>
                    <h2
                        class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl"
                    >
                        One workspace, two experiences
                    </h2>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2">
                    <div
                        v-for="role in roles"
                        :key="role.title"
                        class="group rounded-2xl p-8 transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#272727]/5"
                        :class="role.card"
                    >
                        <component
                            :is="role.icon"
                            class="size-7 transition-transform group-hover:scale-110"
                        />
                        <p class="mt-4 text-xl font-semibold tracking-tight">
                            {{ role.title }}
                        </p>
                        <ul class="mt-4 grid gap-3 text-sm" :class="role.muted">
                            <li
                                v-for="point in role.points"
                                :key="point"
                                class="flex items-start gap-2"
                            >
                                <CheckCircle2
                                    class="mt-0.5 size-4 shrink-0"
                                    :class="role.check"
                                />
                                {{ point }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Final call to action -->
            <section class="mx-auto w-full max-w-6xl px-6 pb-16">
                <div
                    class="relative overflow-hidden rounded-2xl bg-[#272727] px-6 py-10 text-[#EFEDE6] transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#272727]/10 sm:px-10"
                >
                    <div
                        class="absolute -top-10 -right-10 size-48 rounded-full bg-[#D4AA7D]/20 blur-3xl"
                    />
                    <div
                        class="absolute -bottom-12 left-1/3 size-48 rounded-full bg-[#90A9B7]/20 blur-3xl"
                    />

                    <div
                        class="relative flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center"
                    >
                        <div>
                            <p
                                class="text-2xl font-semibold tracking-tight sm:text-3xl"
                            >
                                Ready to open the shelves?
                            </p>
                            <p class="mt-2 text-sm text-[#EFEDE6]/70">
                                Sign in to manage the library, and browse the
                                catalog as a borrower.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                class="bg-[#D4AA7D] text-[#272727] hover:bg-[#EFD09E]"
                                as-child
                            >
                                <Link :href="signIn()">Sign in</Link>
                            </Button>
                            <Button
                                variant="ghost"
                                class="text-[#EFEDE6] hover:bg-white/10 hover:text-white"
                                as-child
                            >
                                <Link :href="dashboard()">Go to dashboard</Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-[#e3dfd5] bg-[#EFEDE6]/50">
            <div
                class="mx-auto grid w-full max-w-6xl gap-10 px-6 py-12 md:grid-cols-[1.5fr_1fr_1fr_1fr]"
            >
                <div>
                    <div class="flex items-center gap-3">
                        <AppLogoIcon class="size-9" />
                        <p class="text-lg font-semibold tracking-tight">
                            LibraCore
                        </p>
                    </div>
                    <p
                        class="mt-4 max-w-xs text-sm leading-relaxed text-[#6b675f]"
                    >
                        One clean workspace for the catalog, borrowing,
                        reservations, fines, and reports.
                    </p>
                </div>

                <div v-for="group in footerLinks" :key="group.title">
                    <p
                        class="text-xs font-semibold tracking-widest text-[#8a6234] uppercase"
                    >
                        {{ group.title }}
                    </p>
                    <ul class="mt-4 grid gap-2 text-sm text-[#6b675f]">
                        <li v-for="item in group.links" :key="item.label">
                            <component
                                :is="typeof item.href === 'string' ? 'a' : Link"
                                :href="item.href"
                                class="transition hover:text-[#272727]"
                            >
                                {{ item.label }}
                            </component>
                        </li>
                    </ul>
                </div>

                <div>
                    <p
                        class="text-xs font-semibold tracking-widest text-[#8a6234] uppercase"
                    >
                        Contact
                    </p>
                    <ul class="mt-4 grid gap-3 text-sm text-[#6b675f]">
                        <li class="flex items-center gap-2">
                            <Mail class="size-4 shrink-0 text-[#5c6b3a]" />
                            library@bulacanstateuniversity.edu.ph
                        </li>
                        <li class="flex items-center gap-2">
                            <MapPin class="size-4 shrink-0 text-[#5c6b3a]" />
                            Bulacan State University
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-[#e3dfd5]">
                <div
                    class="mx-auto grid w-full max-w-6xl grid-cols-1 items-center gap-3 px-6 py-5 text-xs text-[#6b675f] sm:grid-cols-[1fr_auto_1fr]"
                >
                    <img
                        src="/images/magellan-logo.png"
                        alt="Magellan"
                        class="mx-auto h-auto w-56 max-w-full bg-transparent object-contain object-left sm:mx-0"
                        loading="lazy"
                    />
                    <p class="text-center">
                        © {{ new Date().getFullYear() }} LibraCore | Library
                        management made simple.
                    </p>
                    <div
                        class="flex items-center justify-center gap-2 sm:justify-end"
                    >
                        <span class="size-2.5 rounded-full bg-[#272727]" />
                        <span class="size-2.5 rounded-full bg-[#D4AA7D]" />
                        <span class="size-2.5 rounded-full bg-[#EFD09E]" />
                        <span class="size-2.5 rounded-full bg-[#D2D8B3]" />
                        <span class="size-2.5 rounded-full bg-[#90A9B7]" />
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
