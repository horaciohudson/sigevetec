<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight, Inbox } from '@lucide/vue';
import { dashboard as clientDashboard } from '@/routes';
import { show as messageShow } from '@/routes/client/messages';
import { formatDateTime, statusStyles } from '@/lib/site';
import type { ClientContactMessageSummary } from '@/types';

defineProps<{
    messages: ClientContactMessageSummary[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: clientDashboard() },
            { title: 'Minhas mensagens', href: '/minhas-mensagens' },
        ],
    },
});
</script>

<template>
    <Head title="Minhas mensagens" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Minhas mensagens
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Acompanhe os contatos enviados à equipe SIGEVETEC.
                </p>
            </div>
            <Link
                :href="clientDashboard()"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium hover:bg-accent"
            >
                <ArrowLeft class="size-4" />
                Voltar ao dashboard
            </Link>
        </div>

        <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
            <ul v-if="messages.length" class="divide-y">
                <li v-for="message in messages" :key="message.id">
                    <Link
                        :href="messageShow(message.id)"
                        class="group flex flex-wrap items-center justify-between gap-4 p-5 transition-colors hover:bg-accent/40"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-sm font-semibold">
                                    {{ message.subject }}
                                </h2>
                                <span
                                    class="rounded-full border px-2 py-0.5 text-[10px] font-medium"
                                    :class="
                                        statusStyles[message.status]?.badge ??
                                        ''
                                    "
                                >
                                    {{ message.status_label }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Enviada em
                                {{
                                    message.created_at
                                        ? formatDateTime(message.created_at)
                                        : '—'
                                }}
                                · Atualizada em
                                {{
                                    message.updated_at
                                        ? formatDateTime(message.updated_at)
                                        : '—'
                                }}
                            </p>
                        </div>
                        <ArrowUpRight
                            class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                        />
                    </Link>
                </li>
            </ul>

            <div v-else class="grid place-items-center px-6 py-16 text-center">
                <span
                    class="grid size-12 place-items-center rounded-full bg-muted text-muted-foreground"
                >
                    <Inbox class="size-5" />
                </span>
                <h2 class="mt-4 text-sm font-semibold">
                    Nenhuma mensagem encontrada
                </h2>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    As mensagens enviadas enquanto você estava conectado
                    aparecerão aqui.
                </p>
            </div>
        </div>
    </div>
</template>
