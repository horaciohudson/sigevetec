<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Paginated, PaginationLink } from '@/types';

const props = defineProps<{
    paginator: Paginated<unknown>;
}>();

const links = computed(() => props.paginator.links);

function label(link: PaginationLink): string {
    if (link.label.includes('Previous')) {
        return 'Anterior';
    }

    if (link.label.includes('Next')) {
        return 'Próxima';
    }

    return link.label.replace('&laquo;', '').replace('&raquo;', '').trim();
}
</script>

<template>
    <div
        v-if="paginator.last_page > 1"
        class="flex flex-col items-center justify-between gap-3 border-t border-border pt-4 sm:flex-row"
    >
        <p class="text-xs text-muted-foreground">
            Mostrando {{ paginator.from }}–{{ paginator.to }} de
            {{ paginator.total }} registros
        </p>

        <nav class="flex flex-wrap items-center gap-1" aria-label="Paginação">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="grid h-8 min-w-8 place-items-center rounded-md border px-2 text-xs font-medium transition-colors"
                    :class="
                        link.active
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                    "
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ label(link) }}
                </Link>
                <span
                    v-else
                    class="grid h-8 min-w-8 place-items-center px-2 text-xs text-muted-foreground/60"
                >
                    {{ label(link) }}
                </span>
            </template>
        </nav>
    </div>
</template>
