<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, FolderOpen } from '@lucide/vue';
import Pagination from '@/components/Pagination.vue';
import ProjectCard from '@/components/site/ProjectCard.vue';
import SectionHeading from '@/components/site/SectionHeading.vue';
import { create as contactCreate } from '@/routes/contact';
import { index as projectsIndex } from '@/routes/projects';
import type { Option, Paginated, Project } from '@/types';

defineProps<{
    projects: Paginated<Project>;
    categories: Option[];
    activeCategory: string | null;
}>();

function categoryHref(value: string | null) {
    return projectsIndex({
        query: value ? { category: value } : {},
    });
}
</script>

<template>
    <Head title="Projetos" />

    <section class="relative overflow-hidden border-b border-white/5">
        <div
            class="mx-auto w-full max-w-7xl px-4 pt-16 pb-14 sm:px-6 lg:px-8 lg:pt-24"
        >
            <SectionHeading
                eyebrow="Portfólio"
                title="Projetos entregues, em produção e gerando resultado."
                description="Sistemas desktop, sites e plataformas SaaS construídos junto com empresas de diferentes setores."
            />

            <div class="mt-10 flex flex-wrap items-center gap-2">
                <Link
                    :href="categoryHref(null)"
                    class="rounded-full border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        activeCategory === null
                            ? 'border-white/20 bg-white text-slate-950'
                            : 'border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white'
                    "
                >
                    Todos
                </Link>
                <Link
                    v-for="category in categories"
                    :key="category.value"
                    :href="categoryHref(category.value)"
                    class="rounded-full border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        activeCategory === category.value
                            ? 'border-white/20 bg-white text-slate-950'
                            : 'border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white'
                    "
                >
                    {{ category.label }}
                </Link>
            </div>
        </div>
    </section>

    <section class="relative">
        <div
            class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20"
        >
            <div
                v-if="projects.data.length > 0"
                class="grid gap-5 md:grid-cols-2 lg:grid-cols-3"
            >
                <ProjectCard
                    v-for="project in projects.data"
                    :key="project.id"
                    :project="project"
                />
            </div>

            <div
                v-else
                class="grid place-items-center rounded-2xl border border-dashed border-white/10 px-6 py-20 text-center"
            >
                <span
                    class="grid size-12 place-items-center rounded-full border border-white/10 bg-white/5 text-slate-400"
                >
                    <FolderOpen class="size-5" />
                </span>
                <h2 class="mt-4 text-lg font-semibold text-white">
                    Nenhum projeto nesta categoria ainda
                </h2>
                <p class="mt-2 max-w-md text-sm text-slate-400">
                    Estamos sempre entregando novos projetos. Escolha outra
                    categoria ou fale com a gente para conhecer cases
                    específicos.
                </p>
                <Link
                    :href="categoryHref(null)"
                    class="mt-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-5 py-2.5 text-sm font-medium text-white hover:bg-white/10"
                >
                    Ver todos os projetos
                </Link>
            </div>

            <div class="mt-10">
                <Pagination :paginator="projects" />
            </div>
        </div>
    </section>

    <section class="relative border-t border-white/5 bg-white/[0.015]">
        <div
            class="mx-auto flex w-full max-w-7xl flex-col items-start justify-between gap-6 px-4 py-14 sm:px-6 md:flex-row md:items-center lg:px-8"
        >
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-white">
                    Quer ver um case parecido com o seu?
                </h2>
                <p class="mt-2 max-w-xl text-sm text-slate-400">
                    Conte o seu cenário e mostramos projetos que resolvem
                    problemas semelhantes ao seu.
                </p>
            </div>
            <Link
                :href="contactCreate()"
                class="inline-flex shrink-0 items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-slate-950 transition-colors hover:bg-cyan-300"
            >
                Falar com a equipe
                <ArrowRight class="size-4" />
            </Link>
        </div>
    </section>
</template>
