<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Pencil } from '@lucide/vue';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit as userEdit, index as usersIndex } from '@/routes/admin/users';
import type { AdminUser } from '@/types';

defineProps<{
    user: AdminUser;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Usuários', href: usersIndex() },
            { title: 'Detalhes', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="user.name" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <Link
                    :href="usersIndex()"
                    class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="size-4" />
                    Voltar para usuários
                </Link>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                    {{ user.name }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ user.email }}
                </p>
            </div>
            <Link
                :href="userEdit({ user: user.id })"
                class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                <Pencil class="size-4" />
                Editar
            </Link>
        </div>

        <div class="max-w-2xl rounded-xl border bg-card p-5 shadow-sm">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-muted-foreground">Papel</dt>
                    <dd class="mt-1 font-medium">
                        {{ user.roles.map((role) => role.name).join(', ') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Situação</dt>
                    <dd class="mt-1 font-medium">
                        {{ user.is_active ? 'Ativo' : 'Inativo' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Cadastro</dt>
                    <dd class="mt-1 font-medium">
                        {{ new Date(user.created_at).toLocaleString('pt-BR') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Última atualização
                    </dt>
                    <dd class="mt-1 font-medium">
                        {{ new Date(user.updated_at).toLocaleString('pt-BR') }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</template>
