<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Cloud, Globe, Monitor } from '@lucide/vue';
import { computed } from 'vue';
import { projectAccents, projectCategoryLabels } from '@/lib/site';
import { show } from '@/routes/projects';
import type { Project } from '@/types';

const props = defineProps<{
    project: Project;
}>();

const accent = computed(
    () => projectAccents[props.project.accent] ?? projectAccents.violet,
);

const category = computed(
    () => projectCategoryLabels[props.project.category] ?? projectCategoryLabels.web,
);

const categoryIcon = computed(() => {
    switch (props.project.category) {
        case 'desktop':
            return Monitor;
        case 'saas':
            return Cloud;
        default:
            return Globe;
    }
});
</script>

<template>
    <Link
        :href="show(project.slug)"
        class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03] transition-all duration-300 hover:-translate-y-1 hover:border-white/20"
    >
        <div
            class="relative flex h-44 items-end overflow-hidden bg-gradient-to-br p-5"
            :class="accent.gradient"
        >
            <div
                class="absolute inset-0 opacity-40 [background-image:linear-gradient(to_right,rgba(255,255,255,0.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.08)_1px,transparent_1px)] [background-size:28px_28px]"
            />
            <component
                :is="categoryIcon"
                class="absolute -right-4 -bottom-4 size-40 text-white/10 transition-transform duration-300 group-hover:scale-105"
            />
            <span
                class="relative rounded-full border border-white/25 bg-black/20 px-3 py-1 text-[11px] font-medium tracking-wide text-white backdrop-blur-sm"
            >
                {{ category.label }}
            </span>
        </div>

        <div class="flex flex-1 flex-col p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">
                        {{ project.client }} · {{ project.year }}
                    </p>
                    <h3 class="mt-1 text-lg font-semibold text-white">
                        {{ project.title }}
                    </h3>
                </div>
                <span
                    class="grid size-8 shrink-0 place-items-center rounded-full border border-white/10 text-slate-400 transition-colors group-hover:border-white/25 group-hover:text-white"
                >
                    <ArrowUpRight class="size-4" />
                </span>
            </div>

            <p class="mt-3 text-sm leading-relaxed text-slate-400">
                {{ project.summary }}
            </p>

            <div class="mt-auto flex flex-wrap gap-1.5 pt-5">
                <span
                    v-for="technology in project.stack"
                    :key="technology"
                    class="rounded-md border border-white/10 bg-white/5 px-2 py-1 text-[11px] text-slate-300"
                >
                    {{ technology }}
                </span>
            </div>
        </div>
    </Link>
</template>
