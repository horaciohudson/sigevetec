<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Clock3, Mail } from '@lucide/vue';
import { dashboard as clientDashboard } from '@/routes';
import { index as messagesIndex } from '@/routes/client/messages';
import { formatDateTime, statusStyles } from '@/lib/site';
import type {
    ClientContactMessage,
    ClientContactMessageHistoryItem,
    ClientContactMessageReply,
} from '@/types';

defineProps<{
    message: ClientContactMessage;
    replies: ClientContactMessageReply[];
    history: ClientContactMessageHistoryItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: clientDashboard() },
            { title: 'Minhas mensagens', href: messagesIndex() },
            { title: 'Detalhes', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="message.subject" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                :href="messagesIndex()"
                class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Minhas mensagens
            </Link>
            <span
                class="rounded-full border px-3 py-1 text-xs font-medium"
                :class="statusStyles[message.status]?.badge ?? ''"
            >
                {{ message.status_label }}
            </span>
        </div>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-5">
                <section
                    class="rounded-xl border bg-card p-6 text-card-foreground shadow-sm"
                >
                    <h1 class="text-xl font-semibold tracking-tight">
                        {{ message.subject }}
                    </h1>
                    <p class="mt-2 text-xs text-muted-foreground">
                        Enviada em
                        {{
                            message.created_at
                                ? formatDateTime(message.created_at)
                                : '—'
                        }}
                    </p>
                    <div class="mt-6 text-sm leading-7 whitespace-pre-wrap">
                        {{ message.message }}
                    </div>
                </section>

                <section
                    class="rounded-xl border bg-card text-card-foreground shadow-sm"
                >
                    <div class="border-b px-6 py-4">
                        <h2 class="text-sm font-semibold">
                            Respostas da equipe
                        </h2>
                    </div>
                    <div v-if="replies.length" class="divide-y">
                        <article
                            v-for="reply in replies"
                            :key="reply.id"
                            class="p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium"
                            >
                                <Mail class="size-4 text-primary" />
                                {{ reply.subject }}
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Enviada em
                                {{
                                    reply.sent_at
                                        ? formatDateTime(reply.sent_at)
                                        : '—'
                                }}
                            </p>
                            <div
                                class="mt-4 text-sm leading-7 whitespace-pre-wrap"
                            >
                                {{ reply.body }}
                            </div>
                        </article>
                    </div>
                    <div
                        v-else
                        class="px-6 py-10 text-sm text-muted-foreground"
                    >
                        Ainda não há respostas enviadas para esta mensagem.
                    </div>
                </section>
            </div>

            <aside
                class="rounded-xl border bg-card p-6 text-card-foreground shadow-sm"
            >
                <div class="flex items-center gap-2 text-sm font-semibold">
                    <Clock3 class="size-4 text-primary" />
                    Histórico do atendimento
                </div>
                <div v-if="history.length" class="mt-5 space-y-5">
                    <div
                        v-for="item in history"
                        :key="item.id"
                        class="relative pl-6"
                    >
                        <span
                            class="absolute top-1.5 left-0 size-2 rounded-full bg-primary"
                        />
                        <p class="text-sm font-medium">{{ item.label }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{
                                item.created_at
                                    ? formatDateTime(item.created_at)
                                    : '—'
                            }}
                        </p>
                    </div>
                </div>
                <p v-else class="mt-5 text-sm text-muted-foreground">
                    Nenhuma atualização pública registrada.
                </p>
            </aside>
        </div>
    </div>
</template>
