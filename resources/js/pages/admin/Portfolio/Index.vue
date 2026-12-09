<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Edit,
    FolderTree,
    Package,
    Plus,
    Search,
    Settings2,
    Star,
    Trash2,
} from '@lucide/vue';
import { reactive } from 'vue';
import Pagination from '@/components/Pagination.vue';
import { Input } from '@/components/ui/input';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as portfolioIndex,
    create as portfolioCreate,
    edit as portfolioEdit,
    destroy as portfolioDestroy,
    publication as portfolioPublication,
} from '@/routes/admin/portfolio';
import {
    store as categoryStore,
    update as categoryUpdate,
    destroy as categoryDestroy,
} from '@/routes/admin/portfolio/categories';
import type {
    Option,
    Paginated,
    PortfolioCategory,
    PortfolioItem,
    PortfolioStatus,
    PortfolioItemType,
} from '@/types';

const props = defineProps<{
    items: Paginated<PortfolioItem>;
    categories: PortfolioCategory[];
    products: Pick<PortfolioItem, 'id' | 'title' | 'slug'>[];
    types: Option[];
    statuses: Option[];
    filters: {
        type: string | null;
        status: string | null;
        published: string;
        search: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Portfólio', href: portfolioIndex() },
        ],
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
    type: props.filters.type ?? '',
    status: props.filters.status ?? '',
    published: props.filters.published ?? '',
});
const categoryForm = reactive({
    id: null as number | null,
    name: '',
    slug: '',
    description: '',
    sort_order: 0,
    is_published: true,
});

function applyFilters(): void {
    router.get(
        portfolioIndex.url(),
        {
            search: filters.search || undefined,
            type: filters.type || undefined,
            status: filters.status || undefined,
            published: filters.published || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters(): void {
    filters.search = '';
    filters.type = '';
    filters.status = '';
    filters.published = '';
    router.get(
        portfolioIndex.url(),
        {},
        { preserveState: true, replace: true },
    );
}

function removeItem(item: PortfolioItem): void {
    if (
        window.confirm(
            `Remover "${item.title}"? Essa ação não pode ser desfeita.`,
        )
    )
        router.delete(portfolioDestroy.url({ portfolioItem: item.slug }), {
            preserveScroll: true,
        });
}

function togglePublication(item: PortfolioItem): void {
    router.patch(
        portfolioPublication.url({ portfolioItem: item.slug }),
        {},
        { preserveScroll: true },
    );
}

function typeLabel(type: PortfolioItemType): string {
    return type === 'product' ? 'Produto' : 'Módulo';
}
function statusLabel(status: PortfolioStatus): string {
    return (
        props.statuses.find((item) => item.value === status)?.label ?? status
    );
}
function saveCategory(): void {
    const action = categoryForm.id
        ? categoryUpdate.url({ portfolioCategory: categoryForm.id })
        : categoryStore.url();
    router[categoryForm.id ? 'put' : 'post'](action, categoryForm, {
        preserveScroll: true,
        onSuccess: () => resetCategory(),
    });
}
function editCategory(category: PortfolioCategory): void {
    Object.assign(categoryForm, category, {
        description: category.description ?? '',
    });
}
function resetCategory(): void {
    Object.assign(categoryForm, {
        id: null,
        name: '',
        slug: '',
        description: '',
        sort_order: 0,
        is_published: true,
    });
}
function removeCategory(category: PortfolioCategory): void {
    if (window.confirm(`Remover a categoria "${category.name}"?`))
        router.delete(categoryDestroy.url({ portfolioCategory: category.id }), {
            preserveScroll: true,
        });
}
</script>

<template>
    <Head title="Portfólio" />
    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Portfólio</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Produtos e módulos publicados no ecossistema.
                </p>
            </div>
            <Link
                :href="portfolioCreate()"
                class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                ><Plus class="size-4" />Novo item</Link
            >
        </div>
        <form
            class="flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm lg:flex-row lg:items-center"
            @submit.prevent="applyFilters"
        >
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                /><Input
                    v-model="filters.search"
                    type="search"
                    placeholder="Buscar por nome..."
                    class="pl-9"
                />
            </div>
            <select
                v-model="filters.type"
                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">Todos os tipos</option>
                <option
                    v-for="type in types"
                    :key="type.value"
                    :value="type.value"
                >
                    {{ type.label }}
                </option>
            </select>
            <select
                v-model="filters.status"
                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">Todos os status</option>
                <option
                    v-for="status in statuses"
                    :key="status.value"
                    :value="status.value"
                >
                    {{ status.label }}
                </option>
            </select>
            <select
                v-model="filters.published"
                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">Publicação</option>
                <option value="1">Publicado</option>
                <option value="0">Oculto</option>
            </select>
            <div class="flex gap-2">
                <button
                    type="submit"
                    class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                >
                    Filtrar</button
                ><button
                    type="button"
                    class="inline-flex h-9 items-center rounded-md border px-3 text-sm font-medium"
                    @click="clearFilters"
                >
                    Limpar
                </button>
            </div>
        </form>
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-sm">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3">Item</th>
                            <th class="px-5 py-3">Tipo</th>
                            <th class="px-5 py-3">Produto principal</th>
                            <th class="px-5 py-3">Categoria</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Publicação</th>
                            <th class="px-5 py-3">Atualizado</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody v-if="items.data.length" class="divide-y">
                        <tr
                            v-for="item in items.data"
                            :key="item.id"
                            class="hover:bg-accent/30"
                        >
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <Package
                                        v-if="item.type === 'product'"
                                        class="size-4 text-primary"
                                    /><FolderTree
                                        v-else
                                        class="size-4 text-violet-500"
                                    />
                                    <div>
                                        <p class="font-medium">
                                            {{ item.title }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.short_description }}
                                        </p>
                                    </div>
                                    <Star
                                        v-if="item.is_featured"
                                        class="ml-1 size-3.5 fill-amber-400 text-amber-400"
                                    />
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                {{ typeLabel(item.type) }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ item.parent?.title ?? '—' }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ item.category?.name ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="rounded-full border px-2 py-0.5 text-[11px]"
                                    >{{ statusLabel(item.status) }}</span
                                >
                            </td>
                            <td class="px-5 py-3">
                                <button
                                    type="button"
                                    class="rounded-full border px-2 py-0.5 text-[11px]"
                                    @click="togglePublication(item)"
                                >
                                    {{
                                        item.is_published
                                            ? 'Publicado'
                                            : 'Oculto'
                                    }}
                                </button>
                            </td>
                            <td class="px-5 py-3 text-xs text-muted-foreground">
                                {{ item.updated_at }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="portfolioEdit(item.slug)"
                                        class="grid size-8 place-items-center rounded-md border"
                                        :aria-label="`Editar ${item.title}`"
                                        ><Edit class="size-3.5" /></Link
                                    ><button
                                        type="button"
                                        class="grid size-8 place-items-center rounded-md border border-destructive/30 text-destructive"
                                        @click="removeItem(item)"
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
                v-if="!items.data.length"
                class="grid place-items-center px-6 py-16 text-center"
            >
                <Package class="size-10 text-muted-foreground" />
                <h2 class="mt-4 text-sm font-semibold">
                    Nenhum item encontrado
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Cadastre o primeiro produto ou módulo.
                </p>
                <Link
                    :href="portfolioCreate()"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    ><Plus class="size-4" />Novo item</Link
                >
            </div>
        </div>
        <Pagination :paginator="items" />
        <div
            class="grid gap-4 rounded-xl border bg-card p-5 shadow-sm lg:grid-cols-[0.8fr_1.2fr]"
        >
            <div>
                <div class="flex items-center gap-2">
                    <Settings2 class="size-4" />
                    <h2 class="text-sm font-semibold">Categorias</h2>
                </div>
                <p class="mt-1 text-xs text-muted-foreground">
                    Organize os itens publicados por categoria.
                </p>
                <form class="mt-4 space-y-3" @submit.prevent="saveCategory">
                    <Input
                        v-model="categoryForm.name"
                        placeholder="Nome da categoria"
                        required
                    /><Input
                        v-model="categoryForm.slug"
                        placeholder="Slug opcional"
                    /><Input
                        v-model="categoryForm.description"
                        placeholder="Descrição opcional"
                    />
                    <div class="flex gap-2">
                        <Input
                            v-model="categoryForm.sort_order"
                            type="number"
                            min="0"
                            placeholder="Ordem"
                        /><label class="flex items-center gap-2 text-xs"
                            ><input
                                v-model="categoryForm.is_published"
                                type="checkbox"
                            />
                            Publicada</label
                        >
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="submit"
                            class="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground"
                        >
                            {{ categoryForm.id ? 'Salvar' : 'Criar' }}</button
                        ><button
                            v-if="categoryForm.id"
                            type="button"
                            class="rounded-md border px-3 py-2 text-sm"
                            @click="resetCategory"
                        >
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
            <div class="space-y-2">
                <div
                    v-for="category in categories"
                    :key="category.id"
                    class="flex items-center justify-between rounded-md border p-3 text-sm"
                >
                    <div>
                        <p class="font-medium">{{ category.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ category.is_published ? 'Publicada' : 'Oculta' }}
                            · ordem {{ category.sort_order }}
                        </p>
                    </div>
                    <div class="flex gap-1">
                        <button
                            type="button"
                            class="rounded border p-1.5"
                            @click="editCategory(category)"
                        >
                            <Edit class="size-3.5" /></button
                        ><button
                            type="button"
                            class="rounded border border-destructive/30 p-1.5 text-destructive"
                            @click="removeCategory(category)"
                        >
                            <Trash2 class="size-3.5" />
                        </button>
                    </div>
                </div>
                <p
                    v-if="!categories.length"
                    class="rounded-md border border-dashed p-4 text-xs text-muted-foreground"
                >
                    Nenhuma categoria cadastrada.
                </p>
            </div>
        </div>
    </div>
</template>
