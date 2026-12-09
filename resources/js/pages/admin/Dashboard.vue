<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    FolderKanban,
    Inbox,
    Layers,
    MailOpen,
    MessageSquare,
    Plus,
    Archive,
    Clock3,
    MailCheck,
} from '@lucide/vue';
import { computed, reactive } from 'vue';
import MessageVolumeChart from '@/components/admin/MessageVolumeChart.vue';
import {
    contactStatusLabels,
    formatDate,
    projectCategoryLabels,
    statusStyles,
} from '@/lib/site';
import { home } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as messagesIndex,
    show as messageShow,
} from '@/routes/admin/messages';
import {
    create as projectCreate,
    edit as projectEdit,
    index as projectsIndex,
} from '@/routes/admin/projects';
import { index as servicesIndex } from '@/routes/admin/services';
import type {
    ContactMessage,
    MessageProductivity,
    MessageVolumePoint,
    Project,
} from '@/types';

const props = defineProps<{
    stats: {
        messages: number;
        unread: number;
        open: number;
        replied: number;
        archived: number;
        sentReplies: number;
        failedReplies: number;
        projects: number;
        services: number;
    };
    statusBreakdown: Array<{
        status: string;
        label: string;
        count: number;
    }>;
    period: number;
    periodOptions: Array<{ value: number; label: string }>;
    productivity: MessageProductivity;
    volumeByDate: MessageVolumePoint[];
    recentMessages: ContactMessage[];
    recentProjects: Project[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: adminDashboard(),
            },
        ],
    },
});

const totalMessages = computed(() =>
    props.statusBreakdown.reduce((total, item) => total + item.count, 0),
);

const filters = reactive({
    period: props.period,
});

function applyPeriod(): void {
    router.get(
        adminDashboard.url(),
        { period: filters.period },
        { preserveState: true, replace: true },
    );
}

function formatMinutes(value: number | null): string {
    if (value === null) {
        return 'Sem dados';
    }

    if (value < 60) {
        return `${Math.round(value)} min`;
    }

    const hours = Math.floor(value / 60);
    const minutes = Math.round(value % 60);

    return minutes === 0 ? `${hours}h` : `${hours}h ${minutes}min`;
}

function statusWidth(count: number): string {
    if (totalMessages.value === 0) {
        return '0%';
    }

    return `${Math.round((count / totalMessages.value) * 100)}%`;
}

const cards = computed(() => [
    {
        title: 'Mensagens recebidas',
        value: props.stats.messages,
        hint: `${props.stats.open} aguardando resposta`,
        icon: MessageSquare,
        href: messagesIndex(),
        accent: 'text-cyan-300 bg-cyan-500/10',
    },
    {
        title: 'Não lidas',
        value: props.stats.unread,
        hint: 'Precisam de atenção',
        icon: Inbox,
        href: messagesIndex(),
        accent: 'text-amber-300 bg-amber-500/10',
    },
    {
        title: 'Respondidas',
        value: props.stats.replied,
        hint: `${props.stats.sentReplies} com resposta enviada`,
        icon: MailCheck,
        href: messagesIndex(),
        accent: 'text-emerald-300 bg-emerald-500/10',
    },
    {
        title: 'Arquivadas',
        value: props.stats.archived,
        hint: 'Encerradas por arquivamento',
        icon: Archive,
        href: messagesIndex(),
        accent: 'text-slate-300 bg-slate-500/10',
    },
    {
        title: 'Projetos no portfólio',
        value: props.stats.projects,
        hint: 'Publicados no site',
        icon: FolderKanban,
        href: projectsIndex(),
        accent: 'text-violet-300 bg-violet-500/10',
    },
    {
        title: 'Serviços ativos',
        value: props.stats.services,
        hint: 'Exibidos na página de serviços',
        icon: Layers,
        href: servicesIndex(),
        accent: 'text-emerald-300 bg-emerald-500/10',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Visão geral
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Acompanhe as mensagens do site e o conteúdo publicado.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link
                    :href="home()"
                    class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                >
                    Ver site
                    <ArrowUpRight class="size-4" />
                </Link>
                <Link
                    :href="projectCreate()"
                    class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    <Plus class="size-4" />
                    Novo projeto
                </Link>
            </div>
            <div class="flex items-center gap-2">
                <label
                    for="dashboard-period"
                    class="text-xs text-muted-foreground"
                >
                    Período
                </label>
                <select
                    id="dashboard-period"
                    v-model.number="filters.period"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                    @change="applyPeriod"
                >
                    <option
                        v-for="option in periodOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
            <Link
                v-for="card in cards"
                :key="card.title"
                :href="card.href"
                class="group rounded-xl border bg-card p-5 text-card-foreground shadow-sm transition-colors hover:bg-accent/40"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="grid size-10 place-items-center rounded-lg"
                        :class="card.accent"
                    >
                        <component :is="card.icon" class="size-5" />
                    </span>
                    <ArrowUpRight
                        class="size-4 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                    />
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight">
                    {{ card.value }}
                </p>
                <p class="mt-1 text-sm font-medium">{{ card.title }}</p>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ card.hint }}
                </p>
            </Link>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div
                class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm lg:col-span-2"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold">
                            Volume de mensagens
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Mensagens recebidas no período selecionado
                        </p>
                    </div>
                    <MessageSquare class="size-5 text-primary" />
                </div>
                <div class="mt-5">
                    <MessageVolumeChart :points="volumeByDate" />
                </div>
            </div>

            <div
                class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
            >
                <h2 class="text-sm font-semibold">Produtividade</h2>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Somente respostas enviadas com sucesso
                </p>
                <dl class="mt-5 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <Clock3 class="size-4 text-primary" />
                            <dt class="text-sm">Primeira resposta</dt>
                        </div>
                        <dd class="text-right text-sm font-semibold">
                            {{
                                formatMinutes(productivity.firstResponseMinutes)
                            }}
                            <span
                                class="block text-[11px] font-normal text-muted-foreground"
                            >
                                {{ productivity.firstResponseSamples }} amostras
                            </span>
                        </dd>
                    </div>
                    <div
                        class="flex items-start justify-between gap-3 border-t pt-4"
                    >
                        <div class="flex items-center gap-2">
                            <Archive class="size-4 text-primary" />
                            <dt class="text-sm">Até arquivamento</dt>
                        </div>
                        <dd class="text-right text-sm font-semibold">
                            {{ formatMinutes(productivity.archiveMinutes) }}
                            <span
                                class="block text-[11px] font-normal text-muted-foreground"
                            >
                                {{ productivity.archiveSamples }} eventos
                                message_archived
                            </span>
                        </dd>
                    </div>
                    <div class="border-t pt-4 text-xs text-muted-foreground">
                        {{ stats.failedReplies }} respostas falharam e foram
                        excluídas das médias.
                    </div>
                </dl>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div
                class="rounded-xl border bg-card text-card-foreground shadow-sm lg:col-span-2"
            >
                <div
                    class="flex items-center justify-between gap-4 border-b px-5 py-4"
                >
                    <div>
                        <h2 class="text-sm font-semibold">
                            Mensagens recentes
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Últimos contatos enviados pelo site
                        </p>
                    </div>
                    <Link
                        :href="messagesIndex()"
                        class="text-xs font-medium text-muted-foreground hover:text-foreground"
                    >
                        Ver todas
                    </Link>
                </div>

                <ul v-if="recentMessages.length > 0" class="divide-y">
                    <li v-for="message in recentMessages" :key="message.id">
                        <Link
                            :href="messageShow(message.id)"
                            class="flex items-start gap-3 px-5 py-4 transition-colors hover:bg-accent/40"
                        >
                            <span
                                class="mt-1 size-2 shrink-0 rounded-full"
                                :class="
                                    statusStyles[message.status]?.dot ??
                                    'bg-slate-400'
                                "
                            />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-medium">
                                        {{ message.name }}
                                    </p>
                                    <span
                                        class="rounded-full border px-2 py-0.5 text-[10px] font-medium"
                                        :class="
                                            statusStyles[message.status]
                                                ?.badge ?? ''
                                        "
                                    >
                                        {{
                                            contactStatusLabels[
                                                message.status
                                            ] ?? message.status
                                        }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{ message.company ?? message.email }}
                                </p>
                                <p
                                    class="mt-1 line-clamp-1 text-xs text-muted-foreground"
                                >
                                    {{ message.message }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 text-[11px] text-muted-foreground"
                            >
                                {{ formatDate(message.created_at) }}
                            </span>
                        </Link>
                    </li>
                </ul>

                <div
                    v-else
                    class="grid place-items-center px-5 py-12 text-center"
                >
                    <MailOpen class="size-6 text-muted-foreground" />
                    <p class="mt-2 text-sm text-muted-foreground">
                        Nenhuma mensagem recebida ainda.
                    </p>
                </div>
            </div>

            <div
                class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
            >
                <h2 class="text-sm font-semibold">Mensagens por status</h2>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Distribuição no período selecionado
                </p>

                <div class="mt-5 space-y-4">
                    <div v-for="item in statusBreakdown" :key="item.status">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium">{{ item.label }}</span>
                            <span class="text-muted-foreground">
                                {{ item.count }}
                            </span>
                        </div>
                        <div
                            class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full"
                                :class="
                                    statusStyles[item.status]?.dot ??
                                    'bg-slate-400'
                                "
                                :style="{ width: statusWidth(item.count) }"
                            />
                        </div>
                    </div>
                </div>

                <div class="mt-6 border-t pt-4">
                    <Link
                        :href="projectCreate()"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium transition-colors hover:bg-accent"
                    >
                        <Plus class="size-3.5" />
                        Adicionar projeto
                    </Link>
                </div>
            </div>
        </div>

        <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
            <div
                class="flex items-center justify-between gap-4 border-b px-5 py-4"
            >
                <div>
                    <h2 class="text-sm font-semibold">Projetos recentes</h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Últimas entregas cadastradas no portfólio
                    </p>
                </div>
                <Link
                    :href="projectsIndex()"
                    class="text-xs font-medium text-muted-foreground hover:text-foreground"
                >
                    Gerenciar projetos
                </Link>
            </div>

            <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-4">
                <Link
                    v-for="project in recentProjects"
                    :key="project.id"
                    :href="projectEdit(project.slug)"
                    class="group rounded-lg border p-4 transition-colors hover:bg-accent/40"
                >
                    <p class="text-xs text-muted-foreground">
                        {{
                            projectCategoryLabels[project.category]?.short ??
                            project.category
                        }}
                        · {{ project.year }}
                    </p>
                    <p class="mt-1 text-sm font-medium">{{ project.title }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ project.client }}
                    </p>
                    <p
                        class="mt-3 line-clamp-2 text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ project.summary }}
                    </p>
                </Link>
            </div>
        </div>
    </div>
</template>
