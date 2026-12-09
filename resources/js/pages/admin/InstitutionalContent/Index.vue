<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Landmark, Save, Trash2, Upload } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';

type Section = {
    id: number;
    key: string;
    title: string;
    subtitle: string;
    content: string;
    image_path: string | null;
    image_url: string | null;
    image_alt: string;
    settings: Record<string, unknown> | null;
    sort_order: number;
    is_enabled: boolean;
};
type TimelineItem = {
    id: number;
    period: string;
    title: string;
    description: string;
    icon: string;
    sort_order: number;
    is_visible: boolean;
};
type Value = {
    id: number;
    title: string;
    description: string;
    icon: string;
    sort_order: number;
    is_visible: boolean;
};

const props = defineProps<{
    sections: Section[];
    timelineItems: TimelineItem[];
    values: Value[];
}>();

const sectionForm = useForm({
    page: 'about',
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
const timelineForm = useForm({
    period: '',
    title: '',
    description: '',
    icon: '',
    sort_order: 0,
    is_visible: true,
});
const valueForm = useForm({
    title: '',
    description: '',
    icon: '',
    sort_order: 0,
    is_visible: true,
});

function settingsText(section: Section): string {
    return JSON.stringify(section.settings ?? {}, null, 2);
}
function updateSection(
    section: Section,
    settingsJson = settingsText(section),
    image: File | null = null,
    removeImage = false,
): void {
    try {
        JSON.parse(settingsJson || '{}');
    } catch {
        return;
    }

    const form = useForm({
        key: section.key,
        title: section.title ?? '',
        subtitle: section.subtitle ?? '',
        content: section.content ?? '',
        image_alt: section.image_alt ?? '',
        settings: settingsJson,
        sort_order: section.sort_order,
        is_enabled: section.is_enabled,
        image,
        remove_image: removeImage,
    });
    form.transform((data) => ({
        ...data,
        settings: JSON.parse(data.settings || '{}'),
        _method: 'put',
    })).post(`/admin/conteudo-institucional/secoes/${section.id}`, {
        forceFormData: true,
        preserveScroll: true,
    });
}
function setSectionImage(event: Event): void {
    sectionForm.image = (event.target as HTMLInputElement).files?.[0] ?? null;
}
function setExistingSectionImage(section: Section, event: Event): void {
    updateSection(
        section,
        settingsText(section),
        (event.target as HTMLInputElement).files?.[0] ?? null,
    );
}
function removeSectionImage(section: Section): void {
    if (window.confirm('Remover esta imagem?'))
        updateSection(section, settingsText(section), null, true);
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
        .post('/admin/conteudo-institucional/secoes', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => sectionForm.reset(),
        });
}
function createTimeline(): void {
    timelineForm.post('/admin/conteudo-institucional/timeline', {
        preserveScroll: true,
        onSuccess: () => timelineForm.reset(),
    });
}
function updateTimeline(item: TimelineItem): void {
    router.put(`/admin/conteudo-institucional/timeline/${item.id}`, item, {
        preserveScroll: true,
    });
}
function removeTimeline(item: TimelineItem): void {
    if (window.confirm(`Excluir "${item.title}"?`))
        router.delete(`/admin/conteudo-institucional/timeline/${item.id}`, {
            preserveScroll: true,
        });
}
function createValue(): void {
    valueForm.post('/admin/conteudo-institucional/valores', {
        preserveScroll: true,
        onSuccess: () => valueForm.reset(),
    });
}
function updateValue(item: Value): void {
    router.put(`/admin/conteudo-institucional/valores/${item.id}`, item, {
        preserveScroll: true,
    });
}
function removeValue(item: Value): void {
    if (window.confirm(`Excluir "${item.title}"?`))
        router.delete(`/admin/conteudo-institucional/valores/${item.id}`, {
            preserveScroll: true,
        });
}
</script>

<template>
    <Head title="Conteúdo Institucional" />
    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="adminDashboard()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                ><ArrowLeft class="size-4" />Voltar para o dashboard</Link
            >
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                Conteúdo Institucional
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Gerencie somente o conteúdo cadastrado para a página Sobre.
            </p>
        </div>

        <section
            class="max-w-5xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <div class="flex items-center gap-2">
                <Landmark class="size-4" />
                <h2 class="text-sm font-semibold">Seções da página Sobre</h2>
            </div>
            <form
                class="grid gap-3 rounded-lg border border-dashed p-4 sm:grid-cols-2"
                @submit.prevent="createSection"
            >
                <Input
                    v-model="sectionForm.key"
                    placeholder="Chave: hero, history, values"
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
                    placeholder="Conteúdo"
                /><textarea
                    v-model="sectionForm.settings"
                    rows="3"
                    class="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                    placeholder='JSON estruturado: {"points":[],"items":[]}'
                /><Input
                    v-model="sectionForm.image_alt"
                    placeholder="Texto alternativo da imagem"
                /><input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="rounded-md border border-input px-3 py-2 text-sm"
                    @change="setSectionImage"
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
            <div
                v-for="section in sections"
                :key="section.id"
                class="grid gap-3 rounded-lg border p-4"
            >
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
                <textarea
                    :value="settingsText(section)"
                    rows="4"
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
                        :alt="section.image_alt || section.title"
                        class="h-16 max-w-40 rounded border object-contain p-1"
                    /><input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="rounded-md border border-input px-3 py-2 text-xs"
                        @change="setExistingSectionImage(section, $event)"
                    /><Button
                        v-if="section.image_url"
                        type="button"
                        variant="ghost"
                        @click="removeSectionImage(section)"
                        ><Trash2 class="size-4" />Remover imagem</Button
                    >
                </div>
                <p class="text-xs text-muted-foreground">
                    Chave: {{ section.key }}. Edite o JSON e saia do campo para
                    salvar a seção.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    class="w-fit"
                    @click="updateSection(section)"
                    ><Save class="size-4" />Salvar seção</Button
                >
            </div>
            <p
                v-if="!sections.length"
                class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            >
                Nenhuma seção cadastrada. A página pública permanecerá sem
                conteúdo fictício.
            </p>
        </section>

        <section
            class="max-w-5xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <h2 class="text-sm font-semibold">Linha do tempo</h2>
            <form
                class="grid gap-3 rounded-lg border border-dashed p-4 sm:grid-cols-5"
                @submit.prevent="createTimeline"
            >
                <Input
                    v-model="timelineForm.period"
                    placeholder="Ano/período"
                    required
                /><Input
                    v-model="timelineForm.title"
                    placeholder="Título"
                    required
                /><Input
                    v-model="timelineForm.icon"
                    placeholder="Ícone"
                /><Input
                    v-model.number="timelineForm.sort_order"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                /><label class="flex items-center gap-2 text-sm"
                    ><input v-model="timelineForm.is_visible" type="checkbox" />
                    Visível</label
                ><textarea
                    v-model="timelineForm.description"
                    rows="2"
                    class="rounded-md border border-input bg-transparent px-3 py-2 text-sm sm:col-span-4"
                    placeholder="Descrição"
                    required
                /><Button type="submit">Adicionar acontecimento</Button>
            </form>
            <div
                v-for="item in timelineItems"
                :key="item.id"
                class="grid gap-2 rounded-lg border p-3 sm:grid-cols-[100px_1fr_1fr_80px_auto]"
            >
                <Input v-model="item.period" /><Input
                    v-model="item.title"
                /><Input v-model="item.description" /><Input
                    v-model.number="item.sort_order"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                />
                <div class="flex gap-1">
                    <Button
                        type="button"
                        variant="outline"
                        @click="updateTimeline(item)"
                        ><Save class="size-4" /></Button
                    ><Button
                        type="button"
                        variant="ghost"
                        @click="removeTimeline(item)"
                        ><Trash2 class="size-4"
                    /></Button>
                </div>
            </div>
        </section>

        <section
            class="max-w-5xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <h2 class="text-sm font-semibold">Valores institucionais</h2>
            <form
                class="grid gap-3 rounded-lg border border-dashed p-4 sm:grid-cols-5"
                @submit.prevent="createValue"
            >
                <Input
                    v-model="valueForm.title"
                    placeholder="Título"
                    required
                /><Input v-model="valueForm.icon" placeholder="Ícone" /><Input
                    v-model.number="valueForm.sort_order"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                /><label class="flex items-center gap-2 text-sm"
                    ><input v-model="valueForm.is_visible" type="checkbox" />
                    Visível</label
                ><Button type="submit">Adicionar valor</Button
                ><textarea
                    v-model="valueForm.description"
                    rows="2"
                    class="rounded-md border border-input px-3 py-2 text-sm sm:col-span-4"
                    placeholder="Descrição"
                    required
                />
            </form>
            <div
                v-for="item in values"
                :key="item.id"
                class="grid gap-2 rounded-lg border p-3 sm:grid-cols-[1fr_80px_1fr_80px_auto]"
            >
                <Input v-model="item.title" /><Input
                    v-model="item.icon"
                    placeholder="Ícone"
                /><Input v-model="item.description" /><Input
                    v-model.number="item.sort_order"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                />
                <div class="flex gap-1">
                    <Button
                        type="button"
                        variant="outline"
                        @click="updateValue(item)"
                        ><Save class="size-4" /></Button
                    ><Button
                        type="button"
                        variant="ghost"
                        @click="removeValue(item)"
                        ><Trash2 class="size-4"
                    /></Button>
                </div>
            </div>
        </section>
    </div>
</template>
