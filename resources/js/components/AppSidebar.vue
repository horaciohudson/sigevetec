<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ExternalLink,
    FolderKanban,
    Inbox,
    Landmark,
    Layers,
    LayoutGrid,
    LogOut,
    Package,
    Settings,
    Users,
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
import { dashboard, home, logout } from '@/routes';
import { index as clientMessagesIndex } from '@/routes/client/messages';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as messagesIndex } from '@/routes/admin/messages';
import { index as projectsIndex } from '@/routes/admin/projects';
import { index as servicesIndex } from '@/routes/admin/services';
import { index as portfolioIndex } from '@/routes/admin/portfolio';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const page = usePage();
const csrfToken =
    document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') ?? '';
const isAdminAreaAvailable = computed(() => page.props.canAccessAdmin);
const dashboardUrl = computed(() =>
    isAdminAreaAvailable.value ? adminDashboard() : dashboard(),
);

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: dashboardUrl.value,
        icon: LayoutGrid,
    },
    ...(isAdminAreaAvailable.value
        ? [
              {
                  title: 'Mensagens',
                  href: messagesIndex(),
                  icon: Inbox,
                  badge: page.props.unreadMessages,
              },
              {
                  title: 'Projetos',
                  href: projectsIndex(),
                  icon: FolderKanban,
              },
              {
                  title: 'Serviços',
                  href: servicesIndex(),
                  icon: Layers,
              },
              ...(page.props.canManagePortfolio
                  ? [
                        {
                            title: 'Portfólio',
                            href: portfolioIndex(),
                            icon: Package,
                        },
                    ]
                  : []),
              ...(page.props.canManageUsers
                  ? [
                        {
                            title: 'Usuários',
                            href: usersIndex(),
                            icon: Users,
                        },
                    ]
                  : []),
              ...(page.props.canManageSiteSettings
                  ? [
                        {
                            title: 'Configurações do site',
                            href: '/admin/configuracoes/site',
                            icon: Settings,
                        },
                    ]
                  : []),
              ...(page.props.canManageInstitutionalContent
                  ? [
                        {
                            title: 'Configuração inicial',
                            href: '/admin/configuracao-inicial',
                            icon: Landmark,
                        },
                        {
                            title: 'Sobre',
                            href: '/admin/conteudo-institucional',
                            icon: Landmark,
                        },
                        {
                            title: 'Conteúdo Institucional',
                            href: '/admin/conteudo-institucional',
                            icon: Landmark,
                        },
                        {
                            title: 'Home',
                            href: '/admin/conteudo-institucional/home',
                            icon: Landmark,
                        },
                        {
                            title: 'Contato',
                            href: '/admin/conteudo-institucional/contato',
                            icon: Landmark,
                        },
                    ]
                  : []),
          ]
        : [
              {
                  title: 'Minhas mensagens',
                  href: clientMessagesIndex(),
                  icon: Inbox,
              },
          ]),
]);

const footerNavItems: NavItem[] = [
    {
        title: 'Ver site',
        href: home(),
        icon: ExternalLink,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardUrl">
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
            <NavUser />
            <SidebarMenu class="px-2">
                <SidebarMenuItem>
                    <SidebarMenuButton
                        class="text-neutral-600 hover:text-neutral-800 dark:text-neutral-300 dark:hover:text-neutral-100"
                        as-child
                        tooltip="Voltar"
                    >
                        <a :href="home().url">
                            <ExternalLink />
                            <span>Voltar</span>
                        </a>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <NavFooter :items="footerNavItems" class="p-2" />
            <SidebarMenu class="px-2 pb-2">
                <SidebarMenuItem>
                    <form method="post" :action="logout().url" class="w-full">
                        <input type="hidden" name="_token" :value="csrfToken" />
                        <SidebarMenuButton
                            type="submit"
                            class="w-full"
                            data-test="logout-button"
                            tooltip="Sair"
                        >
                            <LogOut />
                            <span>Sair</span>
                        </SidebarMenuButton>
                    </form>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
