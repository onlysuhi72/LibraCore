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

const page = usePage();
const isAdmin = computed(() => (page.props.auth.user as User)?.role === 'admin');

const adminNavItems = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Books', href: adminBooks(), icon: BookOpen },
    { title: 'Categories', href: adminCategories(), icon: Tags },
    { title: 'Borrowing', href: adminBorrowings(), icon: ClipboardList },
    { title: 'Reservations', href: adminReservations(), icon: Clock },
    { title: 'Borrowers', href: adminBorrowers(), icon: Users },
    { title: 'Fines', href: adminFines(), icon: Wallet },
    { title: 'Reports', href: adminReports(), icon: BarChart3 },
    { title: 'Settings', href: adminSettings(), icon: Settings },
]);

const borrowerNavItems = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Browse Books', href: catalog(), icon: BookOpen },
    { title: 'My Borrowings', href: myBorrowings(), icon: BookMarked },
    { title: 'My Reservations', href: myReservations(), icon: Clock },
    { title: 'My Fines', href: myFines(), icon: Wallet },
    { title: 'Notifications', href: notifications(), icon: Bell },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                v-if="isAdmin"
                label="Library administration"
                :items="adminNavItems"
            />
            <NavMain
                v-else
                label="My library"
                :items="borrowerNavItems"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
