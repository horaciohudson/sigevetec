<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUpRight,
    CheckCircle2,
    Star,
} from '@lucide/vue';
import ProjectCard from '@/components/site/ProjectCard.vue';
import SectionHeading from '@/components/site/SectionHeading.vue';
import ServiceCard from '@/components/site/ServiceCard.vue';
import { create as contactCreate } from '@/routes/contact';
import { index as projectsIndex } from '@/routes/projects';
import { index as servicesIndex } from '@/routes/services';
import type { Project, Service, SiteStats } from '@/types';

defineProps<{
    services: Service[];
    featuredProjects: Project[];
    stats: SiteStats;
}>();

const processSteps = [
    {
        number: '01',
        title: 'Diagnóstico',
        description:
            'Entendemos o processo atual, os gargalos e o que precisa mudar. Nada de começar a codar antes de clareza.',
    },
    {
        number: '02',
        title: 'Desenho da solução',
        description:
            'Definimos escopo, arquitetura, protótipos e prioridades. Você aprova cada etapa antes do desenvolvimento.',
    },
    {
        number: '03',
        title: 'Construção',
        description:
            'Entregas a cada duas semanas, com ambiente de testes e acompanhamento direto com quem está desenvolvendo.',
    },
    {
        number: '04',
        title: 'Evolução',
        description:
            'Publicamos, treinamos a equipe e seguimos evoluindo o produto com suporte e melhorias contínuas.',
    },
];

const testimonials = [
    {
        quote: 'Substituímos três planilhas e um sistema que travava por um software que a equipe realmente quer usar. O fechamento mensal caiu de três dias para algumas horas.',
        name: 'Marcos Vinícius',
        role: 'Diretor de operações',
        company: 'TransLog Brasil',
    },
    {
        quote: 'A Sigevetec entendeu o nosso negócio antes de propor tecnologia. Hoje temos um SaaS que cresce junto com a rede e um time que responde rápido.',
        name: 'Dra. Helena Prado',
        role: 'Sócia-fundadora',
        company: 'Rede Clínica Viva',
    },
];
</script>

<template>
    <Head title="Engenharia de software sob medida" />

    <section class="relative overflow-hidden">
        <div
            class="mx-auto grid w-full max-w-7xl gap-14 px-4 pt-16 pb-20 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:px-8 lg:pt-24 lg:pb-28"
        >
            <div>
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs text-slate-300"
                >
                    <span class="size-1.5 rounded-full bg-emerald-400" />
                    Estúdio de software desde 2014
                </span>

                <h1
                    class="mt-6 text-4xl leading-[1.05] font-semibold tracking-tight text-white sm:text-5xl lg:text-6xl"
                >
                    Software sob medida para
                    <span
                        class="bg-gradient-to-r from-violet-300 via-cyan-300 to-emerald-300 bg-clip-text text-transparent"
                    >
                        operações que não podem parar.
                    </span>
                </h1>

                <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-400">
                    Desenvolvemos sistemas desktop, sites e plataformas SaaS
                    para empresas que precisam de tecnologia confiável, entregue
                    com clareza e suporte de verdade.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <Link
                        :href="contactCreate()"
                        class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-violet-500 to-cyan-400 px-6 py-3 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90"
                    >
                        Começar um projeto
                        <ArrowRight class="size-4" />
                    </Link>
                    <Link
                        :href="projectsIndex()"
                        class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-6 py-3 text-sm font-medium text-white transition-colors hover:bg-white/10"
                    >
                        Ver projetos entregues
                        <ArrowUpRight class="size-4" />
                    </Link>
                </div>

                <div
                    class="mt-10 grid max-w-lg grid-cols-3 gap-6 border-t border-white/10 pt-6"
                >
                    <div>
                        <p class="text-2xl font-semibold text-white">
                            {{ stats.projects }}+
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            projetos entregues
                        </p>
                    </div>
                    <div>
                        <p class="text-2xl font-semibold text-white">
                            {{ stats.clients }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            empresas atendidas
                        </p>
                    </div>
                    <div>
                        <p class="text-2xl font-semibold text-white">
                            {{ stats.satisfaction }}%
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            de satisfação
                        </p>
                    </div>
                </div>
            </div>

            <div class="relative">
                <div
                    class="absolute -inset-6 rounded-[2rem] bg-gradient-to-br from-violet-500/20 via-transparent to-cyan-400/20 blur-2xl"
                />
                <div
                    class="relative overflow-hidden rounded-2xl border border-white/10 bg-[#0b0f1a] shadow-2xl shadow-black/40"
                >
                    <div
                        class="flex items-center gap-2 border-b border-white/5 px-4 py-3"
                    >
                        <span class="size-2.5 rounded-full bg-rose-400/80" />
                        <span class="size-2.5 rounded-full bg-amber-400/80" />
                        <span class="size-2.5 rounded-full bg-emerald-400/80" />
                        <span
                            class="ml-3 truncate rounded-md bg-white/5 px-3 py-1 text-[11px] text-slate-500"
                        >
                            painel.sigevetec.com.br
                        </span>
                    </div>

                    <div class="space-y-5 p-5 sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs text-slate-500">
                                    Visão geral da operação
                                </p>
                                <p class="mt-1 text-lg font-semibold text-white">
                                    Bom dia, equipe.
                                </p>
                            </div>
                            <span
                                class="rounded-full border border-emerald-400/30 bg-emerald-400/10 px-2.5 py-1 text-[11px] text-emerald-300"
                            >
                                Tudo estável
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div
                                class="rounded-xl border border-white/5 bg-white/[0.03] p-3"
                            >
                                <p class="text-[10px] text-slate-500 uppercase">
                                    Pedidos
                                </p>
                                <p class="mt-1 text-lg font-semibold text-white">
                                    1.284
                                </p>
                                <p class="text-[11px] text-emerald-400">
                                    +12,4%
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-white/5 bg-white/[0.03] p-3"
                            >
                                <p class="text-[10px] text-slate-500 uppercase">
                                    Receita
                                </p>
                                <p class="mt-1 text-lg font-semibold text-white">
                                    R$ 96k
                                </p>
                                <p class="text-[11px] text-emerald-400">
                                    +8,1%
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-white/5 bg-white/[0.03] p-3"
                            >
                                <p class="text-[10px] text-slate-500 uppercase">
                                    SLA
                                </p>
                                <p class="mt-1 text-lg font-semibold text-white">
                                    99,9%
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    últimos 30 dias
                                </p>
                            </div>
                        </div>

                        <div
                            class="rounded-xl border border-white/5 bg-white/[0.03] p-4"
                        >
                            <div class="flex items-end gap-2.5">
                                <span
                                    v-for="height in [38, 52, 44, 66, 58, 74, 62, 88, 70, 96, 82, 100]"
                                    :key="height"
                                    class="flex-1 rounded-t bg-gradient-to-t from-violet-500/40 to-cyan-400/80"
                                    :style="{ height: `${height}px` }"
                                />
                            </div>
                            <div
                                class="mt-3 flex items-center justify-between text-[10px] text-slate-500"
                            >
                                <span>Jan</span>
                                <span>Jun</span>
                                <span>Dez</span>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-xl border border-white/5 bg-white/[0.03] p-3"
                        >
                            <span
                                class="grid size-8 place-items-center rounded-lg bg-cyan-400/10 text-cyan-300"
                            >
                                <CheckCircle2 class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-white">
                                    Backup automático concluído
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    há 4 minutos · 1,8 GB
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="absolute -right-3 -bottom-5 hidden rounded-xl border border-white/10 bg-[#0b0f1a] px-4 py-3 shadow-xl shadow-black/40 sm:block"
                >
                    <p class="text-[10px] tracking-wide text-slate-500 uppercase">
                        No ar desde
                    </p>
                    <p class="text-sm font-semibold text-white">2014</p>
                </div>
            </div>
        </div>
    </section>

    <section class="relative border-y border-white/5 bg-white/[0.015]">
        <div
            class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24"
        >
            <div class="flex flex-wrap items-end justify-between gap-6">
                <SectionHeading
                    eyebrow="O que fazemos"
                    title="Três frentes, um mesmo padrão de engenharia."
                    description="Do aplicativo instalado na fábrica ao produto SaaS com milhares de usuários: cuidamos da solução inteira."
                />
                <Link
                    :href="servicesIndex()"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-cyan-300 hover:text-cyan-200"
                >
                    Ver todos os serviços
                    <ArrowUpRight class="size-4" />
                </Link>
            </div>

            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <ServiceCard
                    v-for="service in services"
                    :key="service.id"
                    :service="service"
                />
            </div>
        </div>
    </section>

    <section class="relative">
        <div
            class="mx-auto grid w-full max-w-7xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-24"
        >
            <div>
                <SectionHeading
                    eyebrow="Como trabalhamos"
                    title="Previsibilidade do primeiro dia ao pós-lançamento."
                    description="Você não contrata uma caixa-preta. Acompanha o projeto de perto, entende cada decisão e recebe o código que sustenta o seu negócio."
                />
                <ul class="mt-8 space-y-3">
                    <li
                        v-for="item in [
                            'Escopo e orçamento definidos por escrito',
                            'Entregas a cada duas semanas',
                            'Código e infraestrutura sob seu domínio',
                            'Suporte direto com o time que desenvolveu',
                        ]"
                        :key="item"
                        class="flex items-start gap-3 text-sm text-slate-300"
                    >
                        <CheckCircle2
                            class="mt-0.5 size-4 shrink-0 text-emerald-400"
                        />
                        {{ item }}
                    </li>
                </ul>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div
                    v-for="step in processSteps"
                    :key="step.number"
                    class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"
                >
                    <p
                        class="text-sm font-semibold text-transparent"
                        style="
                            background-image: linear-gradient(
                                90deg,
                                #c4b5fd,
                                #67e8f9
                            );
                            background-clip: text;
                        "
                    >
                        {{ step.number }}
                    </p>
                    <h3 class="mt-3 text-base font-semibold text-white">
                        {{ step.title }}
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-400">
                        {{ step.description }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="relative border-y border-white/5 bg-white/[0.015]">
        <div
            class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24"
        >
            <div class="flex flex-wrap items-end justify-between gap-6">
                <SectionHeading
                    eyebrow="Projetos"
                    title="Software que já está rodando e gerando resultado."
                    description="Selecionamos alguns cases para mostrar como traduzimos problemas reais em produtos digitais."
                />
                <Link
                    :href="projectsIndex()"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-cyan-300 hover:text-cyan-200"
                >
                    Ver portfólio completo
                    <ArrowUpRight class="size-4" />
                </Link>
            </div>

            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <ProjectCard
                    v-for="project in featuredProjects"
                    :key="project.id"
                    :project="project"
                />
            </div>
        </div>
    </section>

    <section class="relative">
        <div
            class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24"
        >
            <SectionHeading
                eyebrow="Quem confia"
                title="Relações longas começam com entregas bem feitas."
                align="center"
            />

            <div class="mx-auto mt-12 grid max-w-5xl gap-5 md:grid-cols-2">
                <figure
                    v-for="testimonial in testimonials"
                    :key="testimonial.name"
                    class="flex flex-col rounded-2xl border border-white/10 bg-white/[0.03] p-6"
                >
                    <div class="flex gap-1">
                        <Star
                            v-for="star in 5"
                            :key="star"
                            class="size-3.5 fill-amber-400 text-amber-400"
                        />
                    </div>
                    <blockquote
                        class="mt-4 flex-1 text-sm leading-relaxed text-slate-300"
                    >
                        “{{ testimonial.quote }}”
                    </blockquote>
                    <figcaption class="mt-6 flex items-center gap-3">
                        <span
                            class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-violet-500/30 to-cyan-400/30 text-xs font-semibold text-white"
                        >
                            {{ testimonial.name.charAt(0) }}
                        </span>
                        <div>
                            <p class="text-sm font-medium text-white">
                                {{ testimonial.name }}
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ testimonial.role }} · {{ testimonial.company }}
                            </p>
                        </div>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="relative">
        <div
            class="mx-auto w-full max-w-7xl px-4 pb-24 sm:px-6 lg:px-8"
        >
            <div
                class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-violet-600/20 via-[#0b0f1a] to-cyan-500/20 px-6 py-14 text-center sm:px-12"
            >
                <div
                    class="pointer-events-none absolute -top-24 left-1/2 size-72 -translate-x-1/2 rounded-full bg-cyan-400/15 blur-3xl"
                />
                <p
                    class="relative text-xs font-semibold tracking-[0.2em] text-cyan-300 uppercase"
                >
                    Vamos conversar
                </p>
                <h2
                    class="relative mx-auto mt-3 max-w-2xl text-3xl font-semibold tracking-tight text-white sm:text-4xl"
                >
                    Tem um processo que precisa de software?
                </h2>
                <p
                    class="relative mx-auto mt-4 max-w-xl text-sm leading-relaxed text-slate-400"
                >
                    Conte o que você precisa. Em até 1 dia útil respondemos com
                    próximos passos, sem compromisso.
                </p>
                <Link
                    :href="contactCreate()"
                    class="relative mt-7 inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-slate-950 transition-colors hover:bg-cyan-300"
                >
                    Solicitar conversa
                    <ArrowRight class="size-4" />
                </Link>
            </div>
        </div>
    </section>
</template>
