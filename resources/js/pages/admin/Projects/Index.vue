<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { FolderKanban, Pencil, Plus, Search, Star, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import Pagination from '@/components/Pagination.vue';
import { Input } from '@/components/ui/input';
import { projectAccents, projectCategoryLabels } from '@/lib/site';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as projectCreate,
    destroy as projectDestroy,
    edit as projectEdit,
    index as projectsIndex,
} from '@/routes/admin/projects';
import type { Option, Paginated, Project } from '@/types';

const props = defineProps<{
    projects: Paginated<Project>;
    categories: Option[];
    filters: {
        category: string | null;
        search: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Projetos', href: projectsIndex() },
        ],
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
    category: props.filters.category ?? '',
});

function applyFilters(): void {
    router.get(
        projectsIndex.url(),
        {
            search: filters.search || undefined,
            category: filters.category || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    filters.search = '';
    filters.category = '';
    router.get(projectsIndex.url(), {}, { preserveState: true, replace: true });
}

function destroyProject(project: Project): void {
    if (
        !window.confirm(
            `Remover o projeto "${project.title}"? Essa ação não pode ser desfeita.`,
        )
    ) {
        return;
    }

    router.delete(projectDestroy.url({ project: project.slug }), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Projetos" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Projetos</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Cases exibidos no portfólio público.
                </p>
            </div>
            <Link
                :href="projectCreate()"
                class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                <Plus class="size-4" />
                Novo projeto
            </Link>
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
                    placeholder="Buscar por título ou cliente..."
                    class="pl-9"
                />
            </div>

            <select
                v-model="filters.category"
                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
            >
                <option value="">Todas as categorias</option>
                <option
                    v-for="category in categories"
                    :key="category.value"
                    :value="category.value"
                >
                    {{ category.label }}
                </option>
            </select>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    Filtrar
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

        <div
            class="overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3 font-medium">Projeto</th>
                            <th class="px-5 py-3 font-medium">Cliente</th>
                            <th class="px-5 py-3 font-medium">Categoria</th>
                            <th class="px-5 py-3 font-medium">Ano</th>
                            <th class="px-5 py-3 font-medium">Destaque</th>
                            <th class="px-5 py-3 text-right font-medium">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody v-if="projects.data.length > 0" class="divide-y">
                        <tr
                            v-for="project in projects.data"
                            :key="project.id"
                            class="transition-colors hover:bg-accent/30"
                        >
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ project.title }}</p>
                                <p
                                    class="mt-0.5 line-clamp-1 max-w-xs text-xs text-muted-foreground"
                                >
                                    {{ project.summary }}
                                </p>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ project.client }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium"
                                    :class="
                                        projectAccents[project.accent]?.badge ??
                                        ''
                                    "
                                >
                                    {{
                                        projectCategoryLabels[project.category]
                                            ?.short ?? project.category
                                    }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ project.year }}
                            </td>
                            <td class="px-5 py-3">
                                <Star
                                    v-if="project.is_featured"
                                    class="size-4 fill-amber-400 text-amber-400"
                                />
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
                                        :href="projectEdit(project.slug)"
                                        class="grid size-8 place-items-center rounded-md border text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                        :aria-label="`Editar ${project.title}`"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="grid size-8 place-items-center rounded-md border border-destructive/30 text-destructive transition-colors hover:bg-destructive/10"
                                        :aria-label="`Remover ${project.title}`"
                                        @click="destroyProject(project)"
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
                v-if="projects.data.length === 0"
                class="grid place-items-center px-6 py-16 text-center"
            >
                <span
                    class="grid size-12 place-items-center rounded-full bg-muted text-muted-foreground"
                >
                    <FolderKanban class="size-5" />
                </span>
                <h2 class="mt-4 text-sm font-semibold">
                    Nenhum projeto encontrado
                </h2>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    Ajuste os filtros ou cadastre o primeiro projeto do
                    portfólio.
                </p>
                <Link
                    :href="projectCreate()"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    <Plus class="size-4" />
                    Novo projeto
                </Link>
            </div>
        </div>

        <Pagination :paginator="projects" />
    </div>
</template>
