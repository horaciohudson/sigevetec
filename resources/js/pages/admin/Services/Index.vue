<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Layers, Pencil, Plus, Sparkles, Trash2 } from '@lucide/vue';
import { formatCurrency, serviceIcons } from '@/lib/site';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as serviceCreate,
    destroy as serviceDestroy,
    edit as serviceEdit,
    index as servicesIndex,
} from '@/routes/admin/services';
import type { Service } from '@/types';

defineProps<{
    services: Service[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Serviços', href: servicesIndex() },
        ],
    },
});

function destroyService(service: Service): void {
    if (
        !window.confirm(
            `Remover o serviço "${service.title}"? Essa ação não pode ser desfeita.`,
        )
    ) {
        return;
    }

    router.delete(serviceDestroy.url({ service: service.slug }), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Serviços" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Serviços</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Serviços exibidos na página pública de serviços.
                </p>
            </div>
            <Link
                :href="serviceCreate()"
                class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                <Plus class="size-4" />
                Novo serviço
            </Link>
        </div>

        <div
            class="overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3 font-medium">Serviço</th>
                            <th class="px-5 py-3 font-medium">Itens</th>
                            <th class="px-5 py-3 font-medium">A partir de</th>
                            <th class="px-5 py-3 font-medium">Ordem</th>
                            <th class="px-5 py-3 font-medium">Destaque</th>
                            <th class="px-5 py-3 text-right font-medium">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody v-if="services.length > 0" class="divide-y">
                        <tr
                            v-for="service in services"
                            :key="service.id"
                            class="transition-colors hover:bg-accent/30"
                        >
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"
                                    >
                                        <component
                                            :is="
                                                serviceIcons[service.icon] ??
                                                Sparkles
                                            "
                                            class="size-4"
                                        />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium">
                                            {{ service.title }}
                                        </p>
                                        <p
                                            class="mt-0.5 line-clamp-1 max-w-xs text-xs text-muted-foreground"
                                        >
                                            {{ service.tagline }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ service.features.length }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{
                                    formatCurrency(service.starting_price) ??
                                    'Sob consulta'
                                }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ service.sort_order }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    v-if="service.is_featured"
                                    class="rounded-full border border-cyan-500/30 bg-cyan-500/10 px-2.5 py-0.5 text-[11px] font-medium text-cyan-700 dark:text-cyan-300"
                                >
                                    Destaque
                                </span>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    —
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Link
                                        :href="serviceEdit(service.slug)"
                                        class="grid size-8 place-items-center rounded-md border text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                        :aria-label="`Editar ${service.title}`"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="grid size-8 place-items-center rounded-md border border-destructive/30 text-destructive transition-colors hover:bg-destructive/10"
                                        :aria-label="`Remover ${service.title}`"
                                        @click="destroyService(service)"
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
                v-if="services.length === 0"
                class="grid place-items-center px-6 py-16 text-center"
            >
                <span
                    class="grid size-12 place-items-center rounded-full bg-muted text-muted-foreground"
                >
                    <Layers class="size-5" />
                </span>
                <h2 class="mt-4 text-sm font-semibold">
                    Nenhum serviço cadastrado
                </h2>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    Cadastre o primeiro serviço para exibi-lo no site.
                </p>
                <Link
                    :href="serviceCreate()"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    <Plus class="size-4" />
                    Novo serviço
                </Link>
            </div>
        </div>
    </div>
</template>
