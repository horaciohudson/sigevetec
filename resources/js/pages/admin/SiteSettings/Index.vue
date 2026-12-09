<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ExternalLink,
    Globe2,
    Image,
    Palette,
    Plus,
    Save,
    Search,
    Trash2,
} from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard as adminDashboard } from '@/routes/admin';
import { destroy as assetDestroy } from '@/routes/admin/site-settings/assets';
import {
    edit as siteSettingsEdit,
    update as siteSettingsUpdate,
} from '@/routes/admin/site-settings';
import {
    destroy as socialLinkDestroy,
    store as socialLinkStore,
    update as socialLinkUpdate,
} from '@/routes/admin/site-settings/social-links';
import { reactive } from 'vue';

type SiteSetting = {
    id: number;
    company_name: string | null;
    trade_name: string | null;
    tagline: string | null;
    short_description: string | null;
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
    address: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    business_hours: string | null;
    map_url: string | null;
    contact_confirmation_message: string | null;
    meta_title: string | null;
    meta_description: string | null;
    og_title: string | null;
    og_description: string | null;
    twitter_card: string | null;
    robots_index: boolean;
    robots_follow: boolean;
    primary_color: string | null;
    secondary_color: string | null;
    accent_color: string | null;
    theme_color: string | null;
    logo_url: string | null;
    favicon_url: string | null;
    apple_touch_icon_url: string | null;
    og_image_url: string | null;
};

type SocialLink = {
    id: number;
    platform: string;
    label: string;
    url: string;
    icon: string | null;
    sort_order: number;
    is_visible: boolean;
};

type AssetKey = 'logo' | 'favicon' | 'apple_touch_icon' | 'og_image';
type Asset = {
    key: AssetKey;
    routeKey: string;
    label: string;
    url: string | null;
};

const props = defineProps<{
    setting: SiteSetting | null;
    socialLinks: SocialLink[];
}>();

const page = usePage<{
    flash?: { status?: string };
    errors: Record<string, string>;
}>();
const form = useForm({
    company_name: props.setting?.company_name ?? '',
    trade_name: props.setting?.trade_name ?? '',
    tagline: props.setting?.tagline ?? '',
    short_description: props.setting?.short_description ?? '',
    email: props.setting?.email ?? '',
    phone: props.setting?.phone ?? '',
    whatsapp: props.setting?.whatsapp ?? '',
    address: props.setting?.address ?? '',
    city: props.setting?.city ?? '',
    state: props.setting?.state ?? '',
    postal_code: props.setting?.postal_code ?? '',
    business_hours: props.setting?.business_hours ?? '',
    map_url: props.setting?.map_url ?? '',
    contact_confirmation_message:
        props.setting?.contact_confirmation_message ?? '',
    meta_title: props.setting?.meta_title ?? '',
    meta_description: props.setting?.meta_description ?? '',
    og_title: props.setting?.og_title ?? '',
    og_description: props.setting?.og_description ?? '',
    twitter_card: props.setting?.twitter_card ?? 'summary_large_image',
    robots_index: props.setting?.robots_index ?? true,
    robots_follow: props.setting?.robots_follow ?? true,
    primary_color: props.setting?.primary_color ?? '#8b5cf6',
    secondary_color: props.setting?.secondary_color ?? '#22d3ee',
    accent_color: props.setting?.accent_color ?? '#b8ef93',
    theme_color: props.setting?.theme_color ?? '#071018',
    logo: null as File | null,
    favicon: null as File | null,
    apple_touch_icon: null as File | null,
    og_image: null as File | null,
    remove_og_image: false,
});

const socialForm = reactive({
    platform: '',
    label: '',
    url: '',
    icon: '',
    sort_order: 0,
    is_visible: true,
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Configurações do site', href: siteSettingsEdit() },
        ],
    },
});

function save(): void {
    form.transform((data) => ({ ...data, _method: 'put' })).post(
        siteSettingsUpdate().url,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () =>
                form.reset(
                    'logo',
                    'favicon',
                    'apple_touch_icon',
                    'og_image',
                    'remove_og_image',
                ),
        },
    );
}

function addSocialLink(): void {
    router.post(socialLinkStore().url, socialForm, {
        preserveScroll: true,
        onSuccess: () =>
            Object.assign(socialForm, {
                platform: '',
                label: '',
                url: '',
                icon: '',
                sort_order: 0,
                is_visible: true,
            }),
    });
}

function updateSocialLink(link: SocialLink): void {
    router.put(socialLinkUpdate(link.id).url, link, { preserveScroll: true });
}

function removeSocialLink(link: SocialLink): void {
    if (window.confirm(`Remover o link "${link.label}"?`)) {
        router.delete(socialLinkDestroy(link.id).url, { preserveScroll: true });
    }
}

function setAsset(key: AssetKey, event: Event): void {
    form[key] = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function removeAsset(asset: Asset): void {
    if (window.confirm(`Remover ${asset.label.toLowerCase()}?`)) {
        router.delete(assetDestroy(asset.routeKey).url, {
            preserveScroll: true,
        });
    }
}

function restoreAppearance(): void {
    if (
        !window.confirm(
            'Restaurar as cores padrão? A alteração ficará pendente até você salvar as configurações.',
        )
    ) {
        return;
    }

    Object.assign(form, {
        primary_color: '#8b5cf6',
        secondary_color: '#22d3ee',
        accent_color: '#b8ef93',
        theme_color: '#071018',
    });
}

function restoreSeo(): void {
    if (
        !window.confirm(
            'Restaurar o SEO padrão? A alteração ficará pendente até você salvar as configurações.',
        )
    ) {
        return;
    }

    Object.assign(form, {
        meta_title: '',
        meta_description: '',
        og_title: '',
        og_description: '',
        twitter_card: 'summary_large_image',
        robots_index: true,
        robots_follow: true,
        remove_og_image: false,
    });
}

function cancelAppearance(): void {
    form.reset(
        'primary_color',
        'secondary_color',
        'accent_color',
        'theme_color',
    );
}

function cancelSeo(): void {
    form.reset(
        'meta_title',
        'meta_description',
        'og_title',
        'og_description',
        'twitter_card',
        'robots_index',
        'robots_follow',
        'remove_og_image',
    );
}
</script>

<template>
    <Head title="Configurações do site" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div>
            <Link
                :href="adminDashboard()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Voltar para o dashboard
            </Link>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                Configurações do site
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Gerencie a identidade e os dados públicos desta instalação.
            </p>
        </div>

        <div
            v-if="page.props.flash?.status"
            role="status"
            class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300"
        >
            {{ page.props.flash.status }}
        </div>

        <form class="max-w-4xl space-y-5" @submit.prevent="save">
            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <div class="flex items-center gap-2">
                    <Globe2 class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Identidade</h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="company_name">Nome da empresa</Label
                        ><Input
                            id="company_name"
                            v-model="form.company_name"
                        /><InputError :message="form.errors.company_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="trade_name">Nome comercial</Label
                        ><Input
                            id="trade_name"
                            v-model="form.trade_name"
                        /><InputError :message="form.errors.trade_name" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="tagline">Slogan</Label
                        ><Input
                            id="tagline"
                            v-model="form.tagline"
                        /><InputError :message="form.errors.tagline" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="short_description"
                            >Descrição institucional curta</Label
                        ><textarea
                            id="short_description"
                            v-model="form.short_description"
                            rows="3"
                            class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        /><InputError
                            :message="form.errors.short_description"
                        />
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <div class="flex items-center gap-2">
                    <Image class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Imagens</h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div
                        v-for="asset in [
                            {
                                key: 'logo',
                                routeKey: 'logo',
                                label: 'Logo',
                                url: props.setting?.logo_url,
                            },
                            {
                                key: 'favicon',
                                routeKey: 'favicon',
                                label: 'Favicon',
                                url: props.setting?.favicon_url,
                            },
                            {
                                key: 'apple_touch_icon',
                                routeKey: 'apple-touch-icon',
                                label: 'Apple Touch Icon',
                                url: props.setting?.apple_touch_icon_url,
                            },
                        ] as Asset[]"
                        :key="asset.key"
                        class="grid gap-2"
                    >
                        <Label :for="asset.key">{{ asset.label }}</Label>
                        <input
                            :id="asset.key"
                            type="file"
                            accept="image/*,.svg,.ico"
                            class="block w-full rounded-md border border-input px-3 py-2 text-sm"
                            @change="setAsset(asset.key, $event)"
                        />
                        <img
                            v-if="asset.url"
                            :src="asset.url"
                            :alt="asset.label"
                            class="h-16 max-w-full rounded-md border bg-muted object-contain p-2"
                        />
                        <button
                            v-if="asset.url"
                            type="button"
                            class="inline-flex w-fit items-center gap-1.5 text-xs text-destructive hover:underline"
                            @click="removeAsset(asset)"
                        >
                            <Trash2 class="size-3.5" />Remover
                        </button>
                        <InputError :message="form.errors[asset.key]" />
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <div class="flex items-center gap-2">
                    <Search class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">SEO</h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="meta_title">Título padrão</Label
                        ><Input
                            id="meta_title"
                            v-model="form.meta_title"
                            maxlength="255"
                        /><InputError :message="form.errors.meta_title" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="meta_description">Descrição padrão</Label
                        ><textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="3"
                            maxlength="2000"
                            class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        /><InputError :message="form.errors.meta_description" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="og_title">Título Open Graph</Label
                        ><Input
                            id="og_title"
                            v-model="form.og_title"
                            maxlength="255"
                        /><InputError :message="form.errors.og_title" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="twitter_card">Twitter/X Card</Label
                        ><select
                            id="twitter_card"
                            v-model="form.twitter_card"
                            class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="summary_large_image">
                                Imagem grande
                            </option>
                            <option value="summary">Resumo</option></select
                        ><InputError :message="form.errors.twitter_card" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="og_description">Descrição Open Graph</Label
                        ><textarea
                            id="og_description"
                            v-model="form.og_description"
                            rows="3"
                            maxlength="2000"
                            class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        /><InputError :message="form.errors.og_description" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="og_image">Imagem de compartilhamento</Label
                        ><input
                            id="og_image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full rounded-md border border-input px-3 py-2 text-sm"
                            @change="setAsset('og_image', $event)"
                        /><img
                            v-if="
                                props.setting?.og_image_url &&
                                !form.remove_og_image
                            "
                            :src="props.setting.og_image_url"
                            alt="Imagem Open Graph"
                            class="h-20 max-w-full rounded-md border bg-muted object-contain p-2"
                        /><label
                            v-if="props.setting?.og_image_url"
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                            ><input
                                v-model="form.remove_og_image"
                                type="checkbox"
                                class="size-4 accent-primary"
                            />
                            Remover ao salvar a restauração SEO</label
                        ><button
                            v-if="props.setting?.og_image_url"
                            type="button"
                            class="inline-flex w-fit items-center gap-1.5 text-xs text-destructive hover:underline"
                            @click="
                                removeAsset({
                                    key: 'og_image',
                                    routeKey: 'og-image',
                                    label: 'Imagem Open Graph',
                                    url: props.setting.og_image_url,
                                })
                            "
                        >
                            <Trash2 class="size-3.5" />Remover agora</button
                        ><InputError :message="form.errors.og_image" />
                    </div>
                    <label class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.robots_index"
                            type="checkbox"
                            class="size-4 accent-primary"
                        />
                        Permitir indexação</label
                    >
                    <label class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.robots_follow"
                            type="checkbox"
                            class="size-4 accent-primary"
                        />
                        Permitir seguir links</label
                    >
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button type="button" variant="outline" @click="restoreSeo"
                        >Restaurar SEO padrão</Button
                    ><Button type="button" variant="ghost" @click="cancelSeo"
                        >Cancelar alterações de SEO</Button
                    >
                </div>
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <div class="flex items-center gap-2">
                    <Palette class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Aparência</h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-4">
                    <div
                        v-for="color in [
                            { key: 'primary_color', label: 'Primária' },
                            { key: 'secondary_color', label: 'Secundária' },
                            { key: 'accent_color', label: 'Destaque' },
                            { key: 'theme_color', label: 'Navegador' },
                        ]"
                        :key="color.key"
                        class="grid gap-2"
                    >
                        <Label :for="color.key">{{ color.label }}</Label>
                        <div class="flex gap-2">
                            <input
                                :id="color.key"
                                v-model="form[color.key]"
                                type="color"
                                class="h-9 w-12 rounded-md border border-input bg-transparent p-1"
                            /><Input
                                v-model="form[color.key]"
                                maxlength="7"
                                placeholder="#000000"
                            />
                        </div>
                        <InputError :message="form.errors[color.key]" />
                    </div>
                </div>
                <div
                    class="rounded-lg border p-4"
                    :style="{
                        background: form.primary_color,
                        color: form.theme_color,
                    }"
                >
                    <p class="text-sm font-semibold">
                        Pré-visualização da identidade visual
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span
                            class="rounded-full px-3 py-1 text-xs"
                            :style="{ background: form.secondary_color }"
                            >Secundária</span
                        ><span
                            class="rounded-full px-3 py-1 text-xs"
                            :style="{
                                background: form.accent_color,
                                color: form.theme_color,
                            }"
                            >Destaque</span
                        >
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="restoreAppearance"
                        >Restaurar aparência padrão</Button
                    ><Button
                        type="button"
                        variant="ghost"
                        @click="cancelAppearance"
                        >Cancelar alterações de aparência</Button
                    >
                </div>
            </section>

            <section class="space-y-4 rounded-xl border bg-card p-5 shadow-sm">
                <h2 class="text-sm font-semibold">Contato</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="email">E-mail público</Label
                        ><Input
                            id="email"
                            v-model="form.email"
                            type="email"
                        /><InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="phone">Telefone</Label
                        ><Input id="phone" v-model="form.phone" /><InputError
                            :message="form.errors.phone"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="whatsapp">WhatsApp</Label
                        ><Input
                            id="whatsapp"
                            v-model="form.whatsapp"
                        /><InputError :message="form.errors.whatsapp" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="business_hours"
                            >Horário de atendimento</Label
                        ><Input
                            id="business_hours"
                            v-model="form.business_hours"
                        /><InputError :message="form.errors.business_hours" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="address">Endereço</Label
                        ><Input
                            id="address"
                            v-model="form.address"
                        /><InputError :message="form.errors.address" />
                    </div>
                    <div class="grid gap-4 sm:col-span-2 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="city">Cidade</Label
                            ><Input id="city" v-model="form.city" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="state">Estado</Label
                            ><Input
                                id="state"
                                v-model="form.state"
                                maxlength="2"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="postal_code">CEP</Label
                            ><Input
                                id="postal_code"
                                v-model="form.postal_code"
                            />
                        </div>
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="map_url">URL do mapa</Label
                        ><Input
                            id="map_url"
                            v-model="form.map_url"
                            type="url"
                        /><InputError :message="form.errors.map_url" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="contact_confirmation_message"
                            >Mensagem após o envio do contato</Label
                        ><textarea
                            id="contact_confirmation_message"
                            v-model="form.contact_confirmation_message"
                            rows="3"
                            class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        /><InputError
                            :message="form.errors.contact_confirmation_message"
                        />
                    </div>
                </div>
            </section>

            <Button type="submit" :disabled="form.processing"
                ><Save class="size-4" />{{
                    form.processing ? 'Salvando...' : 'Salvar configurações'
                }}</Button
            >
        </form>

        <section
            class="max-w-4xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
        >
            <div>
                <h2 class="text-sm font-semibold">Redes sociais</h2>
                <p class="mt-1 text-xs text-muted-foreground">
                    Cadastre somente links reais da empresa.
                </p>
            </div>
            <form
                class="grid gap-3 rounded-lg border border-dashed p-4 sm:grid-cols-2"
                @submit.prevent="addSocialLink"
            >
                <input
                    v-model="socialForm.platform"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    placeholder="Plataforma"
                    required
                />
                <input
                    v-model="socialForm.label"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    placeholder="Nome de exibição"
                    required
                />
                <input
                    v-model="socialForm.url"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    type="url"
                    placeholder="https://..."
                    required
                />
                <input
                    v-model="socialForm.icon"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    placeholder="Ícone opcional"
                />
                <input
                    v-model.number="socialForm.sort_order"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    type="number"
                    min="0"
                    placeholder="Ordem"
                />
                <label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="socialForm.is_visible"
                        type="checkbox"
                        class="size-4 accent-primary"
                    />
                    Visível</label
                >
                <Button type="submit" class="sm:col-span-2"
                    ><Plus class="size-4" />Adicionar link</Button
                >
            </form>
            <div
                v-for="link in socialLinks"
                :key="link.id"
                class="grid gap-3 rounded-lg border p-4 sm:grid-cols-[1fr_1fr_2fr_100px_auto] sm:items-center"
            >
                <Input v-model="link.platform" aria-label="Plataforma" />
                <Input v-model="link.label" aria-label="Nome" />
                <Input v-model="link.url" type="url" aria-label="URL" />
                <Input
                    v-model.number="link.sort_order"
                    type="number"
                    min="0"
                    aria-label="Ordem"
                />
                <div class="flex items-center justify-end gap-1">
                    <a
                        :href="link.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="grid size-8 place-items-center rounded-md border"
                        aria-label="Abrir link"
                        ><ExternalLink class="size-3.5" /></a
                    ><button
                        type="button"
                        class="grid size-8 place-items-center rounded-md border"
                        @click="updateSocialLink(link)"
                        aria-label="Salvar link"
                    >
                        <Save class="size-3.5" /></button
                    ><button
                        type="button"
                        class="grid size-8 place-items-center rounded-md border border-destructive/30 text-destructive"
                        @click="removeSocialLink(link)"
                        aria-label="Remover link"
                    >
                        <Trash2 class="size-3.5" />
                    </button>
                </div>
            </div>
            <p
                v-if="!socialLinks.length"
                class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            >
                Nenhuma rede social cadastrada.
            </p>
        </section>
    </div>
</template>
