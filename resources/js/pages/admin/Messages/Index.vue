<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Inbox, Search } from '@lucide/vue';
import { computed, reactive } from 'vue';
import Pagination from '@/components/Pagination.vue';
import { Input } from '@/components/ui/input';
import { contactStatusLabels, formatDateTime, statusStyles } from '@/lib/site';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as messagesIndex,
    show as messageShow,
} from '@/routes/admin/messages';
import type { ContactMessage, Option, Paginated } from '@/types';

const props = defineProps<{
    messages: Paginated<ContactMessage>;
    statuses: Option[];
    counts: Record<string, number>;
    filters: {
        status: string | null;
        search: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Mensagens', href: messagesIndex() },
        ],
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

const totalCount = computed(() =>
    Object.values(props.counts).reduce((total, count) => total + count, 0),
);

function applyFilters(): void {
    router.get(
        messagesIndex.url(),
        {
            search: filters.search || undefined,
            status: filters.status || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    filters.search = '';
    filters.status = '';
    router.get(messagesIndex.url(), {}, { preserveState: true, replace: true });
}

function statusHref(status: string | null) {
    return messagesIndex({
        query: {
            ...(status ? { status } : {}),
            ...(filters.search ? { search: filters.search } : {}),
        },
    });
}
</script>

<template>
    <Head title="Mensagens" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Mensagens</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Contatos enviados pelo formulário do site.
                </p>
            </div>
            <span
                class="rounded-full border px-3 py-1 text-xs font-medium text-muted-foreground"
            >
                {{ totalCount }} no total
            </span>
        </div>

        <form
            class="flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm sm:flex-row sm:items-center"
            @submit.prevent="applyFilters"
        >
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="filters.search"
                    type="search"
                    placeholder="Buscar por nome, assunto, e-mail, empresa ou mensagem..."
                    class="pl-9"
                />
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    Buscar
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 items-center rounded-md border px-3 text-sm font-medium hover:bg-accent"
                    @click="clearFilters"
                >
                    Limpar
                </button>
            </div>
        </form>

        <div class="flex flex-wrap gap-2">
            <Link
                :href="statusHref(null)"
                class="rounded-full border px-3 py-1.5 text-xs font-medium transition-colors"
                :class="
                    props.filters.status === null
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
            >
                Todas ({{ totalCount }})
            </Link>
            <Link
                v-for="status in statuses"
                :key="status.value"
                :href="statusHref(status.value)"
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors"
                :class="
                    props.filters.status === status.value
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
            >
                <span
                    class="size-1.5 rounded-full"
                    :class="statusStyles[status.value]?.dot ?? 'bg-slate-400'"
                />
                {{ status.label }} ({{ counts[status.value] ?? 0 }})
            </Link>
        </div>

        <div
            class="overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm"
        >
            <ul v-if="messages.data.length > 0" class="divide-y">
                <li v-for="message in messages.data" :key="message.id">
                    <Link
                        :href="messageShow(message.id)"
                        class="flex flex-col gap-3 px-5 py-4 transition-colors hover:bg-accent/40 sm:flex-row sm:items-center"
                    >
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-full bg-muted text-sm font-semibold uppercase"
                        >
                            {{ message.name.charAt(0) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate text-sm font-medium">
                                    {{ message.name }}
                                </p>
                                <span
                                    class="rounded-full border px-2 py-0.5 text-[10px] font-medium"
                                    :class="
                                        statusStyles[message.status]?.badge ??
                                        ''
                                    "
                                >
                                    {{
                                        contactStatusLabels[message.status] ??
                                        message.status
                                    }}
                                </span>
                            </div>
                            <p
                                class="mt-0.5 truncate text-xs text-muted-foreground"
                            >
                                {{ message.subject }}
                            </p>
                            <p
                                class="mt-0.5 truncate text-xs text-muted-foreground"
                            >
                                {{ message.email }}
                                <template v-if="message.company">
                                    · {{ message.company }}
                                </template>
                            </p>
                            <p
                                class="mt-1 line-clamp-1 text-xs text-muted-foreground"
                            >
                                {{ message.message }}
                            </p>
                        </div>

                        <div
                            class="flex shrink-0 items-center gap-4 sm:flex-col sm:items-end sm:gap-1"
                        >
                            <span
                                v-if="message.service_interest"
                                class="rounded-md border bg-muted/50 px-2 py-0.5 text-[10px] text-muted-foreground"
                            >
                                {{ message.service_interest }}
                            </span>
                            <span class="text-[11px] text-muted-foreground">
                                {{ formatDateTime(message.created_at) }}
                            </span>
                        </div>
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
                    Ajuste os filtros ou aguarde novos contatos enviados pelo
                    site.
                </p>
                <button
                    type="button"
                    class="mt-4 rounded-md border px-4 py-2 text-sm font-medium hover:bg-accent"
                    @click="clearFilters"
                >
                    Limpar filtros
                </button>
            </div>
        </div>

        <Pagination :paginator="messages" />
    </div>
</template>
