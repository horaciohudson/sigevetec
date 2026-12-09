<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Home as HomeIcon, Save, Trash2, Upload } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard as adminDashboard } from '@/routes/admin';

type Section = {
    id: number;
    key: string;
    title: string;
    subtitle: string;
    content: string;
    image_alt: string;
    image_url: string | null;
    settings: Record<string, unknown> | null;
    sort_order: number;
    is_enabled: boolean;
};
type Option = {
    id: number;
    title: string;
    sort_order?: number;
    is_featured?: boolean;
    client?: string;
    year?: number;
};

const props = defineProps<{
    sections: Section[];
    services: Option[];
    products: Option[];
    projects: Option[];
}>();
const sectionForm = useForm({
    key: '',
    title: '',
    subtitle: '',
    content: '',
    image_alt: '',
    settings: '{}',
    sort_order: 0,
    is_enabled: true,
    image: null as File | null,
});

function settingsText(section: Section): string {
    return JSON.stringify(section.settings ?? {}, null, 2);
}
function createSection(): void {
    let settings: Record<string, unknown>;
    try {
        settings = JSON.parse(sectionForm.settings || '{}');
    } catch {
        sectionForm.setError('settings', 'JSON inválido.');
        return;
    }
    sectionForm
        .transform((data) => ({ ...data, settings, _method: 'post' }))
        .post('/admin/conteudo-institucional/home/secoes', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => sectionForm.reset(),
        });
}
function updateSection(section: Section, json = settingsText(section)): void {
    try {
        JSON.parse(json || '{}');
    } catch {
        return;
    }
    const form = useForm({
        key: section.key,
        title: section.title ?? '',
        subtitle: section.subtitle ?? '',
        content: section.content ?? '',
        image_alt: section.image_alt ?? '',
        settings: json,
        sort_order: section.sort_order,
        is_enabled: section.is_enabled,
        image: null as File | null,
        remove_image: false,
    });
    form.transform((data) => ({
        ...data,
        settings: JSON.parse(data.settings || '{}'),
        _method: 'put',
    })).post(`/admin/conteudo-institucional/home/secoes/${section.id}`, {
        forceFormData: true,
        preserveScroll: true,
    });
}
function setImage(event: Event): void {
    sectionForm.image = (event.target as HTMLInputElement).files?.[0] ?? null;
}
function setExistingImage(section: Section, event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (file) updateSectionWithImage(section, file);
}
function updateSectionWithImage(section: Section, image: File): void {
    const form = useForm({
        key: section.key,
        title: section.title ?? '',
        subtitle: section.subtitle ?? '',
        content: section.content ?? '',
        image_alt: section.image_alt ?? '',
        settings: JSON.stringify(section.settings ?? {}),
        sort_order: section.sort_order,
        is_enabled: section.is_enabled,
        image,
        remove_image: false,
    });
    form.transform((data) => ({
        ...data,
        settings: JSON.parse(data.settings || '{}'),
        _method: 'put',
    })).post(`/admin/conteudo-institucional/home/secoes/${section.id}`, {
        forceFormData: true,
        preserveScroll: true,
    });
}
function removeSection(section: Section): void {
    if (window.confirm(`Excluir a seção "${section.key}"?`))
        router.delete(
            `/admin/conteudo-institucional/home/secoes/${section.id}`,
            { preserveScroll: true },
        );
}
function restoreDemo(): void {
    if (
        window.confirm(
            'Restaurar somente as seções Demo da Home? Conteúdo real não será alterado.',
        )
    )
        router.post(
            '/admin/conteudo-institucional/home/restaurar-demo',
            {},
            { preserveScroll: true },
        );
}
</script>

<template>
    <Head title="Home administrável" />
    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                href="/admin/conteudo-institucional"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                ><ArrowLeft class="size-4" />Conteúdo Institucional</Link
            >
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                Home administrável
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Configure a Home usando registros publicados e referências
                persistidas.
            </p>
        </div>

        <section
            class="max-w-6xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <div class="flex items-center gap-2">
                <HomeIcon class="size-4" />
                <h2 class="text-sm font-semibold">Nova seção</h2>
            </div>
            <form
                class="grid gap-3 rounded-lg border border-dashed p-4 sm:grid-cols-2"
                @submit.prevent="createSection"
            >
                <Input
                    v-model="sectionForm.key"
                    placeholder="hero, services, products, projects, specialties, process, indicators, calls"
                    required
                /><Input
                    v-model="sectionForm.title"
                    placeholder="Título"
                /><Input
                    v-model="sectionForm.subtitle"
                    placeholder="Subtítulo"
                /><Input
                    v-model.number="sectionForm.sort_order"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                /><textarea
                    v-model="sectionForm.content"
                    rows="3"
                    class="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                    placeholder="Texto da seção"
                /><textarea
                    v-model="sectionForm.settings"
                    rows="5"
                    class="rounded-md border border-input bg-transparent px-3 py-2 font-mono text-xs"
                    placeholder='JSON: {"selected_ids":[1,2],"limit":3}'
                /><Input
                    v-model="sectionForm.image_alt"
                    placeholder="Texto alternativo da imagem"
                /><input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="rounded-md border border-input px-3 py-2 text-sm"
                    @change="setImage"
                /><label class="flex items-center gap-2 text-sm"
                    ><input v-model="sectionForm.is_enabled" type="checkbox" />
                    Ativa</label
                ><Button
                    type="submit"
                    class="sm:col-span-2"
                    :disabled="sectionForm.processing"
                    ><Upload class="size-4" />Criar seção</Button
                ><InputError
                    :message="sectionForm.errors.key ?? ''"
                /><InputError :message="sectionForm.errors.settings ?? ''" />
            </form>
        </section>

        <section
            class="max-w-6xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold">Seções cadastradas</h2>
                <Button type="button" variant="outline" @click="restoreDemo"
                    >Restaurar conteúdo Demo</Button
                >
            </div>
            <div
                v-for="section in sections"
                :key="section.id"
                class="grid gap-3 rounded-lg border p-4"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        v-if="section.settings?.is_demo"
                        class="rounded-full border border-amber-500/40 bg-amber-500/10 px-2 py-0.5 text-xs text-amber-700 dark:text-amber-300"
                        >Demo</span
                    ><span class="text-xs text-muted-foreground">{{
                        section.settings?.demo_label || 'Conteúdo administrável'
                    }}</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-4">
                    <Input v-model="section.title" placeholder="Título" /><Input
                        v-model="section.subtitle"
                        placeholder="Subtítulo"
                    /><Input
                        v-model.number="section.sort_order"
                        type="number"
                        min="0"
                        placeholder="Ordem"
                    /><label class="flex items-center gap-2 text-sm"
                        ><input v-model="section.is_enabled" type="checkbox" />
                        Ativa</label
                    >
                </div>
                <p class="text-xs text-muted-foreground">
                    Chave: {{ section.key }}
                </p>
                <textarea
                    :value="settingsText(section)"
                    rows="6"
                    class="rounded-md border border-input bg-transparent px-3 py-2 font-mono text-xs"
                    @blur="
                        updateSection(
                            section,
                            ($event.target as HTMLTextAreaElement).value,
                        )
                    "
                />
                <div class="flex flex-wrap items-center gap-2">
                    <img
                        v-if="section.image_url"
                        :src="section.image_url"
                        :alt="section.image_alt || section.title || section.key"
                        class="h-16 max-w-40 rounded border object-contain p-1"
                    /><input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="rounded-md border border-input px-3 py-2 text-xs"
                        @change="setExistingImage(section, $event)"
                    /><Button
                        type="button"
                        variant="outline"
                        @click="updateSection(section)"
                        ><Save class="size-4" />Salvar</Button
                    ><Button
                        type="button"
                        variant="ghost"
                        @click="removeSection(section)"
                        ><Trash2 class="size-4" />Excluir</Button
                    >
                </div>
            </div>
            <p
                v-if="!sections.length"
                class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            >
                Nenhuma seção da Home cadastrada. Execute o comando Demo
                explicitamente para preparar conteúdo inicial.
            </p>
        </section>

        <section class="max-w-6xl rounded-xl border bg-card p-5 shadow-sm">
            <h2 class="text-sm font-semibold">
                Registros elegíveis para seleção
            </h2>
            <div class="mt-4 grid gap-5 md:grid-cols-3">
                <div>
                    <h3
                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Serviços
                    </h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li v-for="item in services" :key="item.id">
                            #{{ item.id }} — {{ item.title }}
                        </li>
                        <li
                            v-if="!services.length"
                            class="text-muted-foreground"
                        >
                            Nenhum serviço cadastrado.
                        </li>
                    </ul>
                </div>
                <div>
                    <h3
                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Produtos publicados
                    </h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li v-for="item in products" :key="item.id">
                            #{{ item.id }} — {{ item.title }}
                        </li>
                        <li
                            v-if="!products.length"
                            class="text-muted-foreground"
                        >
                            Nenhum produto elegível.
                        </li>
                    </ul>
                </div>
                <div>
                    <h3
                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Projetos
                    </h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li v-for="item in projects" :key="item.id">
                            #{{ item.id }} — {{ item.title }} ({{ item.year }})
                        </li>
                        <li
                            v-if="!projects.length"
                            class="text-muted-foreground"
                        >
                            Nenhum projeto cadastrado.
                        </li>
                    </ul>
                </div>
            </div>
            <p class="mt-4 text-xs text-muted-foreground">
                Use <code>selected_ids</code> e <code>limit</code> no JSON de
                cada seção. IDs inexistentes, produtos não publicados ou
                indisponíveis são ignorados na Home pública.
            </p>
        </section>
    </div>
</template>
