<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarDays,
    ClipboardList,
    ExternalLink,
    FolderGit2,
    LayoutGrid,
    Megaphone,
    ShieldCheck,
    Trophy,
    UserRound,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import { dashboard as adminDashboard } from '@/routes/admin';
import type { NavItem } from '@/types';

const page = usePage();
const dashboardHref = computed(() =>
    page.props.auth.user?.role === 'admin' ? adminDashboard() : dashboard(),
);
const mainNavItems = computed<NavItem[]>(() =>
    page.props.auth.user?.role === 'participant'
        ? [
              { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
              {
                  title: 'Pendaftaran Saya',
                  href: '/registrations',
                  icon: ClipboardList,
              },
              { title: 'Perlombaan', href: '/competitions', icon: Trophy },
              {
                  title: 'Jadwal Kegiatan',
                  href: '/timeline',
                  icon: CalendarDays,
              },
              { title: 'Pengumuman', href: '/announcements', icon: Megaphone },
              { title: 'Profil', href: '/settings/profile', icon: UserRound },
              {
                  title: 'Keamanan',
                  href: '/settings/security',
                  icon: ShieldCheck,
              },
          ]
        : [
              {
                  title: 'Dashboard',
                  href: dashboardHref.value,
                  icon: LayoutGrid,
              },
          ],
);

const footerNavItems = computed<NavItem[]>(() =>
    page.props.auth.user?.role === 'participant'
        ? [{ title: 'Kembali ke website', href: '/', icon: ExternalLink }]
        : [
              {
                  title: 'Repository',
                  href: 'https://github.com/laravel/vue-starter-kit',
                  icon: FolderGit2,
              },
              {
                  title: 'Documentation',
                  href: 'https://laravel.com/docs/starter-kits#vue',
                  icon: BookOpen,
              },
          ],
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardHref">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
