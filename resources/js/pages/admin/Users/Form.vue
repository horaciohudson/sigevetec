<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as usersIndex,
    store as userStore,
    update as userUpdate,
} from '@/routes/admin/users';
import { update as updatePassword } from '@/routes/admin/users/password';
import type { AdminUser } from '@/types';

type RoleOption = {
    id: number;
    name: string;
    slug: string;
};

const props = defineProps<{
    user: AdminUser | null;
    roles: RoleOption[];
}>();

const isEditing = !!props.user;

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    password: '',
    password_confirmation: '',
    role: props.user?.roles[0]?.slug ?? 'user',
    is_active: props.user?.is_active ?? true,
});

const passwordForm = useForm({
    password: '',
    password_confirmation: '',
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Usuários', href: usersIndex() },
            { title: 'Formulário', href: '#' },
        ],
    },
});

function submit(): void {
    if (props.user) {
        form.put(userUpdate({ user: props.user.id }).url, {
            preserveScroll: true,
            onSuccess: () => form.reset('password', 'password_confirmation'),
        });
        return;
    }

    form.post(userStore.url(), { preserveScroll: true });
}

function submitPassword(): void {
    if (!props.user) {
        return;
    }

    passwordForm.put(updatePassword({ user: props.user.id }).url, {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head :title="isEditing ? 'Editar usuário' : 'Novo usuário'" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="usersIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Voltar para usuários
            </Link>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                {{ isEditing ? 'Editar usuário' : 'Novo usuário' }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Gerencie identidade, papel e situação da conta.
            </p>
        </div>

        <form class="max-w-2xl space-y-5" @submit.prevent="submit">
            <div class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <h2 class="text-sm font-semibold">Dados da conta</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="name">Nome</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            name="name"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="email">E-mail</Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            name="email"
                            type="email"
                            required
                        />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="role">Papel</Label>
                        <select
                            id="role"
                            v-model="form.role"
                            class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.slug"
                            >
                                {{ role.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.role" />
                    </div>
                    <label
                        v-if="isEditing"
                        class="flex items-center gap-2 pt-2 text-sm"
                    >
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4 accent-primary"
                        />
                        Usuário ativo
                    </label>
                </div>
            </div>

            <div
                v-if="!isEditing"
                class="space-y-4 rounded-xl border bg-card p-5 shadow-sm"
            >
                <h2 class="text-sm font-semibold">Senha inicial</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="password">Senha</Label>
                        <PasswordInput
                            id="password"
                            v-model="form.password"
                            name="password"
                            required
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password_confirmation">Confirmação</Label>
                        <PasswordInput
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            name="password_confirmation"
                            required
                        />
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4" />
                    {{ form.processing ? 'Salvando...' : 'Salvar usuário' }}
                </Button>
                <Link
                    :href="usersIndex()"
                    class="rounded-md border px-3 py-2 text-sm font-medium hover:bg-accent"
                    >Cancelar</Link
                >
            </div>
        </form>

        <form
            v-if="isEditing"
            class="max-w-2xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
            @submit.prevent="submitPassword"
        >
            <h2 class="text-sm font-semibold">Alterar senha</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="new_password">Nova senha</Label>
                    <PasswordInput
                        id="new_password"
                        v-model="passwordForm.password"
                        name="password"
                        required
                    />
                    <InputError :message="passwordForm.errors.password" />
                </div>
                <div class="grid gap-2">
                    <Label for="new_password_confirmation">Confirmação</Label>
                    <PasswordInput
                        id="new_password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        name="password_confirmation"
                        required
                    />
                </div>
            </div>
            <Button type="submit" :disabled="passwordForm.processing"
                >Atualizar senha</Button
            >
        </form>
    </div>
</template>
