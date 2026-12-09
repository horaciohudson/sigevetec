<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2, Users } from '@lucide/vue';
import { reactive } from 'vue';
import Pagination from '@/components/Pagination.vue';
import { Input } from '@/components/ui/input';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as userCreate,
    destroy as userDestroy,
    edit as userEdit,
    index as usersIndex,
} from '@/routes/admin/users';
import type { AdminUser, Paginated } from '@/types';

type RoleOption = {
    id: number;
    name: string;
    slug: string;
};

const props = defineProps<{
    users: Paginated<AdminUser>;
    roles: RoleOption[];
    filters: {
        search: string;
        role: string;
        status: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Usuários', href: usersIndex() },
        ],
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
    status: props.filters.status ?? '',
});

function applyFilters(): void {
    router.get(
        usersIndex.url(),
        {
            search: filters.search || undefined,
            role: filters.role || undefined,
            status: filters.status || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    filters.search = '';
    filters.role = '';
    filters.status = '';
    router.get(usersIndex.url(), {}, { preserveState: true, replace: true });
}

function deleteUser(user: AdminUser): void {
    if (
        !window.confirm(
            `Remover o usuário "${user.name}"? Essa ação não pode ser desfeita.`,
        )
    ) {
        return;
    }

    router.delete(userDestroy.url({ user: user.id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Usuários" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Usuários</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Gerencie contas, papéis e situação de acesso.
                </p>
            </div>
            <Link
                :href="userCreate()"
                class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                <Plus class="size-4" />
                Novo usuário
            </Link>
        </div>

        <form
            class="flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm lg:flex-row lg:items-center"
            @submit.prevent="applyFilters"
        >
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="filters.search"
                    type="search"
                    placeholder="Buscar por nome ou e-mail..."
                    class="pl-9"
                />
            </div>
            <select
                v-model="filters.role"
                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">Todos os papéis</option>
                <option v-for="role in roles" :key="role.id" :value="role.slug">
                    {{ role.name }}
                </option>
            </select>
            <select
                v-model="filters.status"
                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">Todas as situações</option>
                <option value="active">Ativos</option>
                <option value="inactive">Inativos</option>
            </select>
            <button
                type="submit"
                class="inline-flex h-9 items-center justify-center rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                Filtrar
            </button>
            <button
                type="button"
                class="inline-flex h-9 items-center justify-center rounded-md border px-3 text-sm font-medium hover:bg-accent"
                @click="clearFilters"
            >
                Limpar
            </button>
        </form>

        <div
            class="overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3 font-medium">Usuário</th>
                            <th class="px-5 py-3 font-medium">Papel</th>
                            <th class="px-5 py-3 font-medium">Situação</th>
                            <th class="px-5 py-3 font-medium">Cadastro</th>
                            <th class="px-5 py-3 text-right font-medium">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody v-if="users.data.length > 0" class="divide-y">
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="hover:bg-accent/30"
                        >
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ user.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ user.email }}
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    v-for="role in user.roles"
                                    :key="role.id"
                                    class="mr-1 rounded-full border px-2 py-0.5 text-xs"
                                >
                                    {{ role.name }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        user.is_active
                                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                            : 'border-slate-500/30 bg-slate-500/10 text-slate-600 dark:text-slate-300'
                                    "
                                >
                                    {{ user.is_active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{
                                    new Date(
                                        user.created_at,
                                    ).toLocaleDateString('pt-BR')
                                }}
                            </td>
                            <td class="px-5 py-3">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Link
                                        :href="userEdit({ user: user.id })"
                                        class="grid size-8 place-items-center rounded-md border text-muted-foreground hover:bg-accent hover:text-foreground"
                                        :aria-label="`Editar ${user.name}`"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="grid size-8 place-items-center rounded-md border border-destructive/30 text-destructive hover:bg-destructive/10"
                                        :aria-label="`Remover ${user.name}`"
                                        @click="deleteUser(user)"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="users.data.length === 0"
                class="grid place-items-center px-6 py-16 text-center"
            >
                <Users class="size-8 text-muted-foreground" />
                <h2 class="mt-4 text-sm font-semibold">
                    Nenhum usuário encontrado
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Ajuste os filtros ou cadastre um usuário.
                </p>
            </div>
        </div>

        <Pagination :paginator="users" />
    </div>
</template>
