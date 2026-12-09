<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { serviceIcons } from '@/lib/site';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as servicesIndex,
    store as serviceStore,
    update as serviceUpdate,
} from '@/routes/admin/services';
import type { Service } from '@/types';

const props = defineProps<{
    service: Service | null;
}>();

const isEditing = !!props.service;

const icons = [
    { value: 'monitor', label: 'Monitor (sistemas desktop)' },
    { value: 'globe', label: 'Globo (sites)' },
    { value: 'cloud', label: 'Nuvem (SaaS)' },
    { value: 'workflow', label: 'Fluxo (APIs e integrações)' },
    { value: 'database', label: 'Banco de dados (BI)' },
    { value: 'shield', label: 'Escudo (consultoria e segurança)' },
];

const form = useForm({
    title: props.service?.title ?? '',
    slug: props.service?.slug ?? '',
    tagline: props.service?.tagline ?? '',
    description: props.service?.description ?? '',
    icon: props.service?.icon ?? 'monitor',
    features: props.service?.features.join('\n') ?? '',
    starting_price: props.service?.starting_price ?? 0,
    is_featured: props.service?.is_featured ?? false,
    sort_order: props.service?.sort_order ?? 0,
});

const previewIcon = computed(() => serviceIcons[form.icon] ?? Sparkles);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Serviços', href: servicesIndex() },
            { title: 'Formulário', href: '#' },
        ],
    },
});

function submit(): void {
    if (props.service) {
        form.put(serviceUpdate.url({ service: props.service.slug }), {
            preserveScroll: true,
        });

        return;
    }

    form.post(serviceStore.url(), { preserveScroll: true });
}
</script>

<template>
    <Head :title="isEditing ? 'Editar serviço' : 'Novo serviço'" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="servicesIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Voltar para serviços
            </Link>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                {{ isEditing ? 'Editar serviço' : 'Novo serviço' }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Serviços aparecem na home e na página pública de serviços.
            </p>
        </div>

        <form
            class="grid gap-5 lg:grid-cols-[1.4fr_0.6fr]"
            @submit.prevent="submit"
        >
            <div
                class="space-y-4 rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
            >
                <div class="flex items-center gap-3">
                    <span
                        class="grid size-11 place-items-center rounded-xl bg-muted text-muted-foreground"
                    >
                        <component :is="previewIcon" class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold">
                            Conteúdo do serviço
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            O ícone acima reflete a seleção ao lado.
                        </p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="title">Título *</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            name="title"
                            placeholder="Desenvolvimento Java e Spring Boot"
                            :aria-invalid="!!form.errors.title"
                        />
                        <InputError :message="form.errors.title" />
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
                        <InputError :message="form.errors.slug" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="tagline">Frase de destaque *</Label>
                    <Input
                        id="tagline"
                        v-model="form.tagline"
                        name="tagline"
                        placeholder="Sistemas corporativos modernos para operações que precisam evoluir."
                        :aria-invalid="!!form.errors.tagline"
                    />
                    <InputError :message="form.errors.tagline" />
                </div>

                <div class="grid gap-2">
                    <Label for="description">Descrição *</Label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        name="description"
                        rows="5"
                        placeholder="Explique a especialidade, o cenário atendido e o que está incluso."
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        :aria-invalid="!!form.errors.description"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-2">
                    <Label for="features">Itens inclusos *</Label>
                    <textarea
                        id="features"
                        v-model="form.features"
                        name="features"
                        rows="6"
                        placeholder="Ex.: APIs REST com Spring Boot\nEx.: Migração gradual de regras Delphi"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        :aria-invalid="!!form.errors.features"
                    />
                    <p class="text-[11px] text-muted-foreground">
                        Coloque um item por linha.
                    </p>
                    <InputError :message="form.errors.features" />
                </div>
            </div>

            <div class="space-y-5">
                <div
                    class="space-y-4 rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2 class="text-sm font-semibold">Configuração</h2>

                    <div class="grid gap-2">
                        <Label for="icon">Ícone *</Label>
                        <select
                            id="icon"
                            v-model="form.icon"
                            name="icon"
                            class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        >
                            <option
                                v-for="icon in icons"
                                :key="icon.value"
                                :value="icon.value"
                            >
                                {{ icon.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.icon" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="starting_price">Preço inicial (R$)</Label>
                        <Input
                            id="starting_price"
                            v-model="form.starting_price"
                            type="number"
                            name="starting_price"
                            min="0"
                            step="100"
                            placeholder="0"
                            :aria-invalid="!!form.errors.starting_price"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            Use 0 para exibir "Sob consulta".
                        </p>
                        <InputError :message="form.errors.starting_price" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="sort_order">Ordem de exibição</Label>
                        <Input
                            id="sort_order"
                            v-model="form.sort_order"
                            type="number"
                            name="sort_order"
                            min="0"
                            :aria-invalid="!!form.errors.sort_order"
                        />
                        <InputError :message="form.errors.sort_order" />
                    </div>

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
                                Exibe o selo "Mais procurado".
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
                                  : 'Criar serviço'
                        }}
                    </Button>
                    <Link
                        :href="servicesIndex()"
                        class="inline-flex w-full items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition-colors hover:bg-accent"
                    >
                        Cancelar
                    </Link>
                </div>
            </div>
        </form>
    </div>
</template>
