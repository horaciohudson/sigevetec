<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Check, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import { serviceIcons } from '@/lib/site';
import { create as contactCreate } from '@/routes/contact';
import type { Service } from '@/types';

const props = defineProps<{
    service: Service;
}>();

const icon = computed(() => serviceIcons[props.service.icon] ?? Sparkles);
const price = computed(() => {
    if (!props.service.starting_price) {
        return 'Sob consulta';
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
        maximumFractionDigits: 0,
    }).format(props.service.starting_price);
});
</script>

<template>
    <div
        class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-white/20 hover:bg-white/[0.05]"
    >
        <div
            class="pointer-events-none absolute -top-24 -right-24 size-48 rounded-full bg-gradient-to-br from-violet-500/20 to-cyan-400/5 blur-2xl transition-opacity duration-300 group-hover:opacity-100 md:opacity-60"
        />

        <div class="relative flex items-start justify-between gap-4">
            <span
                class="grid size-11 place-items-center rounded-xl border border-white/10 bg-white/5 text-cyan-300"
            >
                <component :is="icon" class="size-5" />
            </span>
            <span
                v-if="service.is_featured"
                class="rounded-full border border-cyan-400/30 bg-cyan-400/10 px-2.5 py-1 text-[11px] font-medium tracking-wide text-cyan-200 uppercase"
            >
                Mais procurado
            </span>
        </div>

        <h3 class="relative mt-5 text-lg font-semibold text-white">
            {{ service.title }}
        </h3>
        <p class="relative mt-2 text-sm leading-relaxed text-slate-400">
            {{ service.tagline }}
        </p>

        <ul class="relative mt-5 space-y-2.5">
            <li
                v-for="feature in service.features"
                :key="feature"
                class="flex items-start gap-2.5 text-sm text-slate-300"
            >
                <Check class="mt-0.5 size-4 shrink-0 text-emerald-400" />
                <span>{{ feature }}</span>
            </li>
        </ul>

        <div
            class="relative mt-auto flex items-end justify-between gap-4 border-t border-white/5 pt-5"
            :class="{ 'mt-6': service.features.length === 0 }"
        >
            <div>
                <p class="text-[11px] tracking-wide text-slate-500 uppercase">
                    A partir de
                </p>
                <p class="text-base font-semibold text-white">{{ price }}</p>
            </div>
            <Link
                :href="contactCreate({ query: { servico: service.title } })"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-cyan-300 transition-colors hover:text-cyan-200"
            >
                Solicitar proposta
                <ArrowUpRight class="size-4" />
            </Link>
        </div>
    </div>
</template>
