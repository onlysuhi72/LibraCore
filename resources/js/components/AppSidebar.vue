<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Bell,
    BookMarked,
    BookOpen,
    ClipboardList,
    Clock,
    LayoutGrid,
    Settings,
    Tags,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminBooks } from '@/routes/admin/books';
import { index as adminBorrowers } from '@/routes/admin/borrowers';
import { index as adminBorrowings } from '@/routes/admin/borrowings';
import { index as adminCategories } from '@/routes/admin/categories';
import { index as adminFines } from '@/routes/admin/fines';
import { index as adminReports } from '@/routes/admin/reports';
import { index as adminReservations } from '@/routes/admin/reservations';
import { edit as adminSettings } from '@/routes/admin/settings';
import { index as myBorrowings } from '@/routes/borrowings';
import { index as catalog } from '@/routes/catalog';
import { index as myFines } from '@/routes/fines';
import { index as notifications } from '@/routes/notifications';
import { index as myReservations } from '@/routes/reservations';
import type { NavItem, User } from '@/types';

type NavGroup = { label: string; items: NavItem[] };

const page = usePage();
const isAdmin = computed(
    () => (page.props.auth.user as User)?.role === 'admin',
);

const adminNavGroups = computed<NavGroup[]>(() => [
    {
        label: 'Overview',
        items: [{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid }],
    },
    {
        label: 'Catalog',
        items: [
            { title: 'Books', href: adminBooks(), icon: BookOpen },
            { title: 'Categories', href: adminCategories(), icon: Tags },
        ],
    },
    {
        label: 'Circulation',
        items: [
            {
                title: 'Borrowing',
                href: adminBorrowings(),
                icon: ClipboardList,
            },
            { title: 'Reservations', href: adminReservations(), icon: Clock },
            { title: 'Fines', href: adminFines(), icon: Wallet },
        ],
    },
    {
        label: 'People',
        items: [{ title: 'Borrowers', href: adminBorrowers(), icon: Users }],
    },
    {
        label: 'System',
        items: [
            { title: 'Reports', href: adminReports(), icon: BarChart3 },
            { title: 'Settings', href: adminSettings(), icon: Settings },
        ],
    },
]);

const borrowerNavGroups = computed<NavGroup[]>(() => [
    {
        label: 'Discover',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
            { title: 'Browse Books', href: catalog(), icon: BookOpen },
        ],
    },
    {
        label: 'My activity',
        items: [
            { title: 'My Borrowings', href: myBorrowings(), icon: BookMarked },
            { title: 'My Reservations', href: myReservations(), icon: Clock },
            { title: 'My Fines', href: myFines(), icon: Wallet },
        ],
    },
    {
        label: 'Updates',
        items: [{ title: 'Notifications', href: notifications(), icon: Bell }],
    },
]);

const navGroups = computed(() =>
    isAdmin.value ? adminNavGroups.value : borrowerNavGroups.value,
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader class="border-b border-sidebar-border/60 pb-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:justify-center"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="gap-0 group-data-[collapsible=icon]:pt-4">
            <NavMain
                v-for="group in navGroups"
                :key="group.label"
                :label="group.label"
                :items="group.items"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
