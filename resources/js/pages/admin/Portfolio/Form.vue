<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ImagePlus, Save, Star, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as portfolioCreate,
    index as portfolioIndex,
    store as portfolioStore,
    update as portfolioUpdate,
} from '@/routes/admin/portfolio';
import { store as portfolioImages } from '@/routes/admin/portfolio/images';
import {
    destroy as imageDestroy,
    cover as imageCover,
} from '@/routes/admin/portfolio/images';
import type {
    Option,
    PortfolioCategory,
    PortfolioImage,
    PortfolioItem,
} from '@/types';

const props = defineProps<{
    item: PortfolioItem | null;
    categories: Pick<PortfolioCategory, 'id' | 'name'>[];
    products: Pick<PortfolioItem, 'id' | 'title' | 'slug'>[];
    types: Option[];
    statuses: Option[];
}>();
const isEditing = !!props.item;
const form = useForm({
    parent_id: props.item?.parent_id ?? null,
    category_id: props.item?.category_id ?? null,
    type: props.item?.type ?? 'product',
    title: props.item?.title ?? '',
    slug: props.item?.slug ?? '',
    short_description: props.item?.short_description ?? '',
    description: props.item?.description ?? '',
    technologies: props.item?.technologies?.join('\n') ?? '',
    features: props.item?.features?.join('\n') ?? '',
    status: props.item?.status ?? 'planned',
    demo_url: props.item?.demo_url ?? '',
    github_url: props.item?.github_url ?? '',
    documentation_url: props.item?.documentation_url ?? '',
    is_published: props.item?.is_published ?? false,
    is_featured: props.item?.is_featured ?? false,
    sort_order: props.item?.sort_order ?? 0,
});
const isModule = computed(() => form.type === 'module');
const imageForm = useForm<{
    image: File | null;
    alt: string;
    caption: string;
    sort_order: number;
    is_cover: boolean;
}>({ image: null, alt: '', caption: '', sort_order: 0, is_cover: false });
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Portfólio', href: portfolioIndex() },
            { title: 'Formulário', href: '#' },
        ],
    },
});
function submit(): void {
    if (props.item) {
        form.put(portfolioUpdate.url({ portfolioItem: props.item.slug }), {
            preserveScroll: true,
        });
    } else {
        form.post(portfolioStore.url(), { preserveScroll: true });
    }
}
function uploadImage(): void {
    if (!props.item || !imageForm.image) return;
    imageForm.post(portfolioImages.url({ portfolioItem: props.item.slug }), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            imageForm.reset();
        },
    });
}
function removeImage(id: number): void {
    if (window.confirm('Remover esta imagem?'))
        router.delete(imageDestroy.url({ portfolioImage: id }), {
            preserveScroll: true,
        });
}
function setCover(id: number): void {
    router.patch(
        imageCover.url({ portfolioImage: id }),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head
        :title="
            isEditing ? 'Editar item de portfólio' : 'Novo item de portfólio'
        "
    />
    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="portfolioIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground"
                ><ArrowLeft class="size-4" />Voltar para portfólio</Link
            >
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                {{ isEditing ? 'Editar item' : 'Novo item' }}
            </h1>
        </div>
        <form
            class="grid gap-5 lg:grid-cols-[1.4fr_0.6fr]"
            @submit.prevent="submit"
        >
            <div class="space-y-5 rounded-xl border bg-card p-5 shadow-sm">
                <h2 class="text-sm font-semibold">Conteúdo</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="title">Nome *</Label
                        ><Input id="title" v-model="form.title" /><InputError
                            :message="form.errors.title"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="slug">Slug</Label
                        ><Input id="slug" v-model="form.slug" /><InputError
                            :message="form.errors.slug"
                        />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="short_description">Descrição resumida *</Label
                    ><textarea
                        id="short_description"
                        v-model="form.short_description"
                        maxlength="300"
                        rows="3"
                        class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                    /><InputError :message="form.errors.short_description" />
                </div>
                <div class="grid gap-2">
                    <Label for="description">Descrição completa *</Label
                    ><textarea
                        id="description"
                        v-model="form.description"
                        rows="10"
                        class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                    /><InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="technologies">Tecnologias</Label
                    ><textarea
                        id="technologies"
                        v-model="form.technologies"
                        rows="4"
                        placeholder="Uma por linha"
                        class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="features">Funcionalidades</Label
                    ><textarea
                        id="features"
                        v-model="form.features"
                        rows="4"
                        placeholder="Uma por linha"
                        class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                    />
                </div>
            </div>
            <div class="space-y-5">
                <div class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                    <h2 class="text-sm font-semibold">Classificação</h2>
                    <div class="grid gap-2">
                        <Label for="type">Tipo *</Label
                        ><select
                            id="type"
                            v-model="form.type"
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option
                                v-for="type in types"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option></select
                        ><InputError :message="form.errors.type" />
                    </div>
                    <div v-if="isModule" class="grid gap-2">
                        <Label for="parent_id">Produto principal *</Label
                        ><select
                            id="parent_id"
                            v-model="form.parent_id"
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option :value="null">Selecione</option>
                            <option
                                v-for="product in products"
                                :key="product.id"
                                :value="product.id"
                            >
                                {{ product.title }}
                            </option></select
                        ><InputError :message="form.errors.parent_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="category_id">Categoria</Label
                        ><select
                            id="category_id"
                            v-model="form.category_id"
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option :value="null">Sem categoria</option>
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="status">Status *</Label
                        ><select
                            id="status"
                            v-model="form.status"
                            class="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            <option
                                v-for="status in statuses"
                                :key="status.value"
                                :value="status.value"
                            >
                                {{ status.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="sort_order">Ordem</Label
                        ><Input
                            id="sort_order"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                        />
                    </div>
                </div>
                <div class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                    <h2 class="text-sm font-semibold">Links</h2>
                    <Input
                        v-model="form.demo_url"
                        placeholder="URL de demonstração"
                    /><Input
                        v-model="form.github_url"
                        placeholder="URL do GitHub"
                    /><Input
                        v-model="form.documentation_url"
                        placeholder="URL da documentação"
                    />
                </div>
                <div
                    v-if="item"
                    class="space-y-4 rounded-xl border bg-card p-5 shadow-sm"
                >
                    <h2 class="text-sm font-semibold">Imagens</h2>
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        @change="
                            imageForm.image =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    /><Input
                        v-model="imageForm.alt"
                        placeholder="Texto alternativo"
                    /><Input
                        v-model="imageForm.caption"
                        placeholder="Legenda opcional"
                    /><label class="flex items-center gap-2 text-sm"
                        ><input v-model="imageForm.is_cover" type="checkbox" />
                        Definir como capa</label
                    ><Button
                        type="button"
                        class="w-full"
                        :disabled="imageForm.processing || !imageForm.image"
                        @click="uploadImage"
                        ><ImagePlus class="size-4" />Adicionar imagem</Button
                    >
                    <div v-if="item.images?.length" class="space-y-2">
                        <div
                            v-for="image in item.images"
                            :key="image.id"
                            class="flex items-center justify-between gap-2 rounded-md border p-2 text-xs"
                        >
                            <span class="truncate"
                                >{{ image.alt
                                }}<strong
                                    v-if="image.is_cover"
                                    class="ml-2 text-primary"
                                    >Capa</strong
                                ></span
                            ><span class="flex gap-1"
                                ><button
                                    type="button"
                                    class="rounded border p-1"
                                    @click="setCover(image.id)"
                                >
                                    <Star class="size-3" /></button
                                ><button
                                    type="button"
                                    class="rounded border border-destructive/30 p-1 text-destructive"
                                    @click="removeImage(image.id)"
                                >
                                    <Trash2 class="size-3" /></button
                            ></span>
                        </div>
                    </div>
                </div>
                <div class="space-y-3 rounded-xl border bg-card p-5 shadow-sm">
                    <label class="flex items-center gap-2 text-sm"
                        ><input v-model="form.is_published" type="checkbox" />
                        Publicado</label
                    ><label class="flex items-center gap-2 text-sm"
                        ><input v-model="form.is_featured" type="checkbox" />
                        Destaque</label
                    ><Button
                        type="submit"
                        class="w-full"
                        :disabled="form.processing"
                        ><Save class="size-4" />{{
                            form.processing
                                ? 'Salvando...'
                                : isEditing
                                  ? 'Salvar alterações'
                                  : 'Criar item'
                        }}</Button
                    ><Link
                        :href="portfolioIndex()"
                        class="inline-flex w-full justify-center rounded-md border px-3 py-2 text-sm"
                        >Cancelar</Link
                    >
                </div>
            </div>
        </form>
    </div>
</template>
