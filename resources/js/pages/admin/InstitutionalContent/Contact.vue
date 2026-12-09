<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Contact as ContactIcon,
    Save,
    Trash2,
    Upload,
} from '@lucide/vue';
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
const props = defineProps<{
    sections: Section[];
    siteSetting: Record<string, string | null> | null;
    services: string[];
}>();
const form = useForm({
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
function text(section: Section): string {
    return JSON.stringify(section.settings ?? {}, null, 2);
}
function create(): void {
    let settings: Record<string, unknown>;
    try {
        settings = JSON.parse(form.settings || '{}');
    } catch {
        form.setError('settings', 'JSON inválido.');
        return;
    }
    form.transform((data) => ({ ...data, settings, _method: 'post' })).post(
        '/admin/conteudo-institucional/contato/secoes',
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        },
    );
}
function update(
    section: Section,
    json = text(section),
    image: File | null = null,
): void {
    try {
        JSON.parse(json || '{}');
    } catch {
        return;
    }
    const request = useForm({
        key: section.key,
        title: section.title ?? '',
        subtitle: section.subtitle ?? '',
        content: section.content ?? '',
        image_alt: section.image_alt ?? '',
        settings: json,
        sort_order: section.sort_order,
        is_enabled: section.is_enabled,
        image,
        remove_image: false,
    });
    request
        .transform((data) => ({
            ...data,
            settings: JSON.parse(data.settings || '{}'),
            _method: 'put',
        }))
        .post(`/admin/conteudo-institucional/contato/secoes/${section.id}`, {
            forceFormData: true,
            preserveScroll: true,
        });
}
function upload(section: Section, event: Event): void {
    const image = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (image) update(section, text(section), image);
}
function remove(section: Section): void {
    if (window.confirm(`Excluir a seção "${section.key}"?`))
        router.delete(
            `/admin/conteudo-institucional/contato/secoes/${section.id}`,
            { preserveScroll: true },
        );
}
</script>
<template>
    <Head title="Contato administrável" />
    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="adminDashboard()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                ><ArrowLeft class="size-4" />Dashboard</Link
            >
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                Contato administrável
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Configure a apresentação sem alterar o formulário ou o módulo de
                mensagens.
            </p>
        </div>
        <section class="max-w-6xl rounded-xl border bg-card p-5 shadow-sm">
            <div class="flex items-center gap-2">
                <ContactIcon class="size-4" />
                <h2 class="text-sm font-semibold">Nova seção de Contato</h2>
            </div>
            <form
                class="mt-4 grid gap-3 sm:grid-cols-2"
                @submit.prevent="create"
            >
                <Input
                    v-model="form.key"
                    placeholder="presentation, commercial, location, form, calls"
                    required
                /><Input v-model="form.title" placeholder="Título" /><Input
                    v-model="form.subtitle"
                    placeholder="Subtítulo"
                /><Input
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                /><textarea
                    v-model="form.content"
                    rows="3"
                    class="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                    placeholder="Texto"
                /><textarea
                    v-model="form.settings"
                    rows="6"
                    class="rounded-md border border-input bg-transparent px-3 py-2 font-mono text-xs"
                    placeholder="JSON de benefícios, campos, mapa e chamadas"
                /><Input
                    v-model="form.image_alt"
                    placeholder="Texto alternativo"
                /><input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="rounded-md border border-input px-3 py-2 text-sm"
                    @change="
                        form.image =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
                /><label class="flex items-center gap-2 text-sm"
                    ><input v-model="form.is_enabled" type="checkbox" />
                    Ativa</label
                ><Button type="submit" class="sm:col-span-2"
                    ><Upload class="size-4" />Criar seção</Button
                ><InputError :message="form.errors.settings ?? ''" />
            </form>
        </section>
        <section
            class="max-w-6xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <h2 class="text-sm font-semibold">Seções cadastradas</h2>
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
                <p class="text-xs text-muted-foreground">
                    Chave: {{ section.key }}
                </p>
                <textarea
                    :value="text(section)"
                    rows="6"
                    class="rounded-md border border-input bg-transparent px-3 py-2 font-mono text-xs"
                    @blur="
                        update(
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
                        @change="upload(section, $event)"
                    /><Button
                        type="button"
                        variant="outline"
                        @click="update(section)"
                        ><Save class="size-4" />Salvar</Button
                    ><Button
                        type="button"
                        variant="ghost"
                        @click="remove(section)"
                        ><Trash2 class="size-4" />Excluir</Button
                    >
                </div>
            </div>
            <p
                v-if="!sections.length"
                class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            >
                Nenhum conteúdo editorial de Contato cadastrado.
            </p>
        </section>
        <section class="max-w-6xl rounded-xl border bg-card p-5 shadow-sm">
            <h2 class="text-sm font-semibold">Configurações reutilizadas</h2>
            <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <p v-for="(value, key) in siteSetting" :key="key">
                    <strong>{{ key }}:</strong> {{ value || 'não configurado' }}
                </p>
            </div>
            <p class="mt-3 text-xs text-muted-foreground">
                O mapa usa <code>map_url</code> e o formulário usa a mensagem de
                confirmação existente em <code>site_settings</code>.
            </p>
        </section>
    </div>
</template>
