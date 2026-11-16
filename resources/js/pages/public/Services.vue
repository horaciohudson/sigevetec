<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    ClipboardList,
    Code2,
    Rocket,
} from '@lucide/vue';
import SectionHeading from '@/components/site/SectionHeading.vue';
import ServiceCard from '@/components/site/ServiceCard.vue';
import { create as contactCreate } from '@/routes/contact';
import type { Service } from '@/types';

defineProps<{
    services: Service[];
}>();

const steps = [
    {
        icon: ClipboardList,
        title: 'Diagnóstico',
        description:
            'Mapeamos o processo atual, as integrações necessárias e o que precisa mudar para o software resolver de verdade.',
    },
    {
        icon: Code2,
        title: 'Construção',
        description:
            'Entregas a cada duas semanas em ambiente de testes, com acompanhamento direto de quem está desenvolvendo.',
    },
    {
        icon: Rocket,
        title: 'Publicação e evolução',
        description:
            'Implantamos, treinamos a equipe e seguimos evoluindo o sistema com suporte e melhorias contínuas.',
    },
];
</script>

<template>
    <Head title="Serviços" />

    <section class="relative overflow-hidden border-b border-white/5">
        <div
            class="mx-auto w-full max-w-7xl px-4 pt-16 pb-20 sm:px-6 lg:px-8 lg:pt-24"
        >
            <SectionHeading
                eyebrow="Serviços"
                title="Do aplicativo instalado ao produto SaaS, com o mesmo cuidado de engenharia."
                description="Cada serviço abaixo é um ponto de partida. Montamos o escopo junto com você, sem pacotes engessados."
            />

            <div class="mt-10 flex flex-wrap items-center gap-3">
                <Link
                    :href="contactCreate()"
                    class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-violet-500 to-cyan-400 px-6 py-3 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90"
                >
                    Solicitar proposta
                    <ArrowRight class="size-4" />
                </Link>
                <Link
                    :href="contactCreate()"
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-6 py-3 text-sm font-medium text-white transition-colors hover:bg-white/10"
                >
                    Tirar uma dúvida
                </Link>
            </div>
        </div>
    </section>

    <section class="relative">
        <div
            class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20"
        >
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <ServiceCard
                    v-for="service in services"
                    :key="service.id"
                    :service="service"
                />
            </div>
        </div>
    </section>

    <section class="relative border-y border-white/5 bg-white/[0.015]">
        <div
            class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24"
        >
            <SectionHeading
                eyebrow="Como entregamos"
                title="Um processo simples de acompanhar."
                description="Você sabe o que está acontecendo em cada etapa, com escopo e orçamento definidos por escrito."
                align="center"
            />

            <div class="mx-auto mt-12 grid max-w-5xl gap-5 md:grid-cols-3">
                <div
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="relative rounded-2xl border border-white/10 bg-white/[0.03] p-6"
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="grid size-11 place-items-center rounded-xl border border-white/10 bg-white/5 text-cyan-300"
                        >
                            <component :is="step.icon" class="size-5" />
                        </span>
                        <span class="text-xs font-medium text-slate-600">
                            0{{ index + 1 }}
                        </span>
                    </div>
                    <h3 class="mt-5 text-base font-semibold text-white">
                        {{ step.title }}
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-400">
                        {{ step.description }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="relative">
        <div class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div
                class="grid gap-8 rounded-3xl border border-white/10 bg-white/[0.03] p-8 sm:p-10 lg:grid-cols-2 lg:items-center"
            >
                <div>
                    <h2
                        class="text-2xl font-semibold tracking-tight text-white sm:text-3xl"
                    >
                        Não encontrou exatamente o que precisa?
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400">
                        A maioria dos nossos projetos começa com um problema
                        específico. Se você já sabe qual é, converse com a gente
                        para desenhar a solução.
                    </p>
                </div>

                <ul class="grid gap-3 sm:grid-cols-2">
                    <li
                        v-for="item in [
                            'Escopo definido antes de começar',
                            'Código-fonte sob seu domínio',
                            'Infraestrutura documentada',
                            'Suporte com o time que desenvolveu',
                        ]"
                        :key="item"
                        class="flex items-start gap-2.5 text-sm text-slate-300"
                    >
                        <CheckCircle2
                            class="mt-0.5 size-4 shrink-0 text-emerald-400"
                        />
                        {{ item }}
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
