<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as projectsIndex,
    store as projectStore,
    update as projectUpdate,
} from '@/routes/admin/projects';
import type { Option, Project } from '@/types';

const props = defineProps<{
    project: Project | null;
    categories: Option[];
}>();

const isEditing = !!props.project;

const form = useForm({
    title: props.project?.title ?? '',
    slug: props.project?.slug ?? '',
    client: props.project?.client ?? '',
    category: props.project?.category ?? 'desktop',
    summary: props.project?.summary ?? '',
    description: props.project?.description ?? '',
    stack: props.project?.stack.join(', ') ?? '',
    year: props.project?.year ?? new Date().getFullYear(),
    url: props.project?.url ?? '',
    is_featured: props.project?.is_featured ?? false,
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Projetos', href: projectsIndex() },
            { title: 'Formulário', href: '#' },
        ],
    },
});

function submit(): void {
    if (props.project) {
        form.put(projectUpdate.url({ project: props.project.slug }), {
            preserveScroll: true,
        });

        return;
    }

    form.post(projectStore.url(), { preserveScroll: true });
}
</script>

<template>
    <Head :title="isEditing ? 'Editar projeto' : 'Novo projeto'" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="projectsIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Voltar para projetos
            </Link>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                {{ isEditing ? 'Editar projeto' : 'Novo projeto' }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Os dados abaixo aparecem no portfólio público do site.
            </p>
        </div>

        <form
            class="grid gap-5 lg:grid-cols-[1.4fr_0.6fr]"
            @submit.prevent="submit"
        >
            <div class="space-y-5">
                <div
                    class="space-y-4 rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2 class="text-sm font-semibold">
                        Informações principais
                    </h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="title">Título *</Label>
                            <Input
                                id="title"
                                v-model="form.title"
                                name="title"
                                placeholder="Gestão de Frota Pro"
                                :aria-invalid="!!form.errors.title"
                            />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="client">Cliente *</Label>
                            <Input
                                id="client"
                                v-model="form.client"
                                name="client"
                                placeholder="Nome da empresa"
                                :aria-invalid="!!form.errors.client"
                            />
                            <InputError :message="form.errors.client" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="slug">Slug</Label>
                            <Input
                                id="slug"
                                v-model="form.slug"
                                name="slug"
                                placeholder="gerado automaticamente"
                                :aria-invalid="!!form.errors.slug"
                            />
                            <p class="text-[11px] text-muted-foreground">
                                Deixe em branco para gerar a partir do título.
                            </p>
                            <InputError :message="form.errors.slug" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="category">Categoria *</Label>
                            <select
                                id="category"
                                v-model="form.category"
                                name="category"
                                class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                :aria-invalid="!!form.errors.category"
                            >
                                <option
                                    v-for="category in categories"
                                    :key="category.value"
                                    :value="category.value"
                                >
                                    {{ category.label }}
                                </option>
                            </select>
                            <InputError :message="form.errors.category" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="year">Ano de entrega *</Label>
                            <Input
                                id="year"
                                v-model="form.year"
                                type="number"
                                name="year"
                                min="1990"
                                max="2100"
                                :aria-invalid="!!form.errors.year"
                            />
                            <InputError :message="form.errors.year" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="url">URL do projeto</Label>
                            <Input
                                id="url"
                                v-model="form.url"
                                type="url"
                                name="url"
                                placeholder="exemplo.com.br"
                                :aria-invalid="!!form.errors.url"
                            />
                            <InputError :message="form.errors.url" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="summary">Resumo *</Label>
                        <textarea
                            id="summary"
                            v-model="form.summary"
                            name="summary"
                            rows="2"
                            maxlength="300"
                            placeholder="Uma frase que resume o projeto."
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            :aria-invalid="!!form.errors.summary"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{ form.summary.length }}/300 caracteres
                        </p>
                        <InputError :message="form.errors.summary" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="description">Descrição *</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            name="description"
                            rows="10"
                            placeholder="Contexto, solução e resultados. Separe parágrafos com uma linha em branco."
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            :aria-invalid="!!form.errors.description"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="stack">Tecnologias *</Label>
                        <Input
                            id="stack"
                            v-model="form.stack"
                            name="stack"
                            placeholder="Laravel, Vue, PostgreSQL"
                            :aria-invalid="!!form.errors.stack"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            Separe as tecnologias por vírgula.
                        </p>
                        <InputError :message="form.errors.stack" />
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div
                    class="space-y-4 rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2 class="text-sm font-semibold">Publicação</h2>

                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-accent/40"
                    >
                        <input
                            v-model="form.is_featured"
                            type="checkbox"
                            name="is_featured"
                            class="mt-0.5 size-4 rounded border-input accent-primary"
                        />
                        <span>
                            <span class="block text-sm font-medium">
                                Destacar na home
                            </span>
                            <span
                                class="mt-0.5 block text-xs text-muted-foreground"
                            >
                                Projetos em destaque aparecem na página inicial.
                            </span>
                        </span>
                    </label>
                </div>

                <div
                    class="space-y-3 rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <Button
                        type="submit"
                        class="w-full"
                        :disabled="form.processing"
                    >
                        <Save class="size-4" />
                        {{
                            form.processing
                                ? 'Salvando...'
                                : isEditing
                                  ? 'Salvar alterações'
                                  : 'Criar projeto'
                        }}
                    </Button>
                    <Link
                        :href="projectsIndex()"
                        class="inline-flex w-full items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                    >
                        Cancelar
                    </Link>
                </div>
            </div>
        </form>
    </div>
</template>
