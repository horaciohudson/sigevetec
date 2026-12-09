<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Mail, Save, Send, TestTube } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as mailEdit,
    sendTest,
    testConnection,
    update,
} from '@/routes/admin/mail';

type MailSetting = {
    host: string;
    port: number;
    username: string | null;
    from_address: string;
    from_name: string;
    enabled: boolean;
    authentication_enabled: boolean;
    starttls: boolean;
    ssl: boolean;
    has_password: boolean;
};

const props = defineProps<{ setting: MailSetting | null }>();
const page = usePage<{
    flash?: {
        status?: string;
        mailTest?: { type: 'success' | 'error'; message: string };
    };
    errors: Record<string, string>;
}>();

const form = useForm({
    host: props.setting?.host ?? '',
    port: props.setting?.port ?? 587,
    username: props.setting?.username ?? '',
    password: '',
    clear_password: false,
    from_address: props.setting?.from_address ?? '',
    from_name: props.setting?.from_name ?? '',
    enabled: props.setting?.enabled ?? false,
    authentication_enabled: props.setting?.authentication_enabled ?? true,
    starttls: props.setting?.starttls ?? true,
    ssl: props.setting?.ssl ?? false,
});

const testForm = useForm({ recipient: '' });

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'E-mail / SMTP', href: mailEdit() },
        ],
    },
});

function save(): void {
    form.put(update().url, {
        preserveScroll: true,
        onSuccess: () => form.reset('password'),
    });
}

function checkConnection(): void {
    form.clearErrors();
    form.post(testConnection().url, { preserveScroll: true });
}

function sendTestEmail(): void {
    testForm.post(sendTest().url, { preserveScroll: true });
}
</script>

<template>
    <Head title="E-mail / SMTP" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="adminDashboard()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Voltar para o dashboard
            </Link>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                E-mail / SMTP
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Configure o remetente usado pelo SIGEVETEC sem editar o .env.
            </p>
        </div>

        <div
            v-if="page.props.flash?.status"
            role="status"
            class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300"
        >
            {{ page.props.flash.status }}
        </div>
        <div
            v-if="page.props.errors.connection"
            role="alert"
            class="rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive"
        >
            {{ page.props.errors.connection }}
        </div>
        <div
            v-if="page.props.flash?.mailTest"
            :role="
                page.props.flash.mailTest.type === 'error' ? 'alert' : 'status'
            "
            class="rounded-lg px-4 py-3 text-sm"
            :class="
                page.props.flash.mailTest.type === 'error'
                    ? 'border border-destructive/30 bg-destructive/10 text-destructive'
                    : 'border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
            "
        >
            {{ page.props.flash.mailTest.message }}
        </div>

        <form class="max-w-3xl space-y-5" @submit.prevent="save">
            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <div class="flex items-center gap-2">
                    <Mail class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Servidor SMTP</h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-[1fr_150px]">
                    <div class="grid gap-2">
                        <Label for="host">Host SMTP</Label>
                        <Input id="host" v-model="form.host" required />
                        <InputError :message="form.errors.host" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="port">Porta</Label>
                        <Input
                            id="port"
                            v-model.number="form.port"
                            type="number"
                            min="1"
                            max="65535"
                            required
                        />
                        <InputError :message="form.errors.port" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="username">Usuário SMTP</Label>
                        <Input
                            id="username"
                            v-model="form.username"
                            autocomplete="username"
                        />
                        <InputError :message="form.errors.username" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password">Senha SMTP</Label>
                        <PasswordInput
                            id="password"
                            v-model="form.password"
                            autocomplete="new-password"
                            :placeholder="
                                setting?.has_password
                                    ? 'Senha já cadastrada'
                                    : ''
                            "
                        />
                        <label
                            v-if="setting?.has_password"
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <input
                                v-model="form.clear_password"
                                type="checkbox"
                                class="size-4 accent-primary"
                            />
                            Remover senha cadastrada
                        </label>
                        <InputError :message="form.errors.password" />
                    </div>
                </div>
                <div class="grid gap-3 text-sm sm:grid-cols-3">
                    <label class="flex items-center gap-2"
                        ><input
                            v-model="form.authentication_enabled"
                            type="checkbox"
                            class="size-4 accent-primary"
                        />
                        Autenticação</label
                    >
                    <label class="flex items-center gap-2"
                        ><input
                            v-model="form.starttls"
                            type="checkbox"
                            class="size-4 accent-primary"
                            :disabled="form.ssl"
                        />
                        STARTTLS</label
                    >
                    <label class="flex items-center gap-2"
                        ><input
                            v-model="form.ssl"
                            type="checkbox"
                            class="size-4 accent-primary"
                            :disabled="form.starttls"
                        />
                        SSL</label
                    >
                </div>
                <InputError :message="form.errors.ssl" />
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <h2 class="text-sm font-semibold">Identidade do remetente</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="from_address">E-mail remetente</Label>
                        <Input
                            id="from_address"
                            v-model="form.from_address"
                            type="email"
                            required
                        />
                        <InputError :message="form.errors.from_address" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="from_name">Nome do remetente</Label>
                        <Input
                            id="from_name"
                            v-model="form.from_name"
                            required
                        />
                        <InputError :message="form.errors.from_name" />
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="form.enabled"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    SMTP habilitado</label
                >
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" :disabled="form.processing"
                    ><Save class="size-4" />
                    {{
                        form.processing ? 'Salvando...' : 'Salvar configuração'
                    }}</Button
                >
                <Button
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="checkConnection"
                    ><TestTube class="size-4" />
                    {{
                        form.processing
                            ? 'Testando conexão...'
                            : 'Testar conexão'
                    }}</Button
                >
            </div>
        </form>

        <form
            v-if="setting"
            class="max-w-3xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
            @submit.prevent="sendTestEmail"
        >
            <div>
                <h2 class="text-sm font-semibold">Enviar e-mail de teste</h2>
                <p class="mt-1 text-xs text-muted-foreground">
                    O teste usa a configuração salva e envia uma mensagem real.
                </p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="grid flex-1 gap-2">
                    <Label for="recipient">Destinatário</Label>
                    <Input
                        id="recipient"
                        v-model="testForm.recipient"
                        type="email"
                        required
                    />
                    <InputError :message="testForm.errors.recipient" />
                </div>
                <Button type="submit" :disabled="testForm.processing"
                    ><Send class="size-4" />
                    {{
                        testForm.processing ? 'Enviando...' : 'Enviar teste'
                    }}</Button
                >
            </div>
        </form>
    </div>
</template>
