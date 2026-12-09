<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    CircleAlert,
    CircleHelp,
    ExternalLink,
    RefreshCw,
} from '@lucide/vue';
import { computed } from 'vue';
import { dashboard as adminDashboard } from '@/routes/admin';

type Item = {
    key: string;
    label: string;
    state: 'completed' | 'pending' | 'optional' | 'manual';
    required: boolean;
    reason: string;
    route: string | null;
    url: string | null;
};
type Step = { key: string; label: string; items: Item[] };
const props = defineProps<{
    overall: {
        completed: number;
        total: number;
        percentage: number;
        state: string;
    };
    steps: Step[];
}>();
const stateLabels: Record<string, string> = {
    completed: 'Concluído',
    pending: 'Pendente',
    optional: 'Opcional',
    manual: 'Verificação manual',
};
const stateClasses: Record<string, string> = {
    completed:
        'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    pending:
        'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    optional: 'border-muted bg-muted/40 text-muted-foreground',
    manual: 'border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300',
};
const overallLabel = computed(
    () => stateLabels[props.overall.state] ?? 'Pendente',
);
function refresh(): void {
    router.reload({ preserveUrl: true });
}
function iconFor(state: string) {
    return state === 'completed'
        ? CheckCircle2
        : state === 'manual'
          ? CircleHelp
          : CircleAlert;
}
</script>
<template>
    <Head title="Configuração inicial" />
    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <Link
                    :href="adminDashboard()"
                    class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    ><ArrowLeft class="size-4" />Voltar para o dashboard</Link
                >
                <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                    Configuração inicial
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Consulte o estado da instalação sem executar ações
                    automaticamente.
                </p>
            </div>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium hover:bg-accent"
                @click="refresh"
            >
                <RefreshCw class="size-4" />Atualizar verificações
            </button>
        </div>
        <section class="max-w-6xl rounded-xl border bg-card p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold">Progresso geral</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ overall.completed }} de
                        {{ overall.total }} requisitos obrigatórios concluídos.
                    </p>
                </div>
                <div class="text-right">
                    <strong class="text-3xl font-semibold"
                        >{{ overall.percentage }}%</strong
                    ><span class="mt-1 block text-xs text-muted-foreground">{{
                        overallLabel
                    }}</span>
                </div>
            </div>
            <div class="mt-4 h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full bg-primary transition-all"
                    :style="{ width: `${overall.percentage}%` }"
                />
            </div>
        </section>
        <div class="grid max-w-6xl gap-4 lg:grid-cols-2">
            <section
                v-for="step in steps"
                :key="step.key"
                class="rounded-xl border bg-card p-5 shadow-sm"
            >
                <h2 class="text-sm font-semibold">{{ step.label }}</h2>
                <div class="mt-4 space-y-2">
                    <div
                        v-for="item in step.items"
                        :key="item.key"
                        class="flex items-start gap-3 rounded-lg border p-3"
                        :class="stateClasses[item.state]"
                    >
                        <component
                            :is="iconFor(item.state)"
                            class="mt-0.5 size-4 shrink-0"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">{{ item.label }}</p>
                            <p class="mt-0.5 text-xs opacity-80">
                                {{ stateLabels[item.state] }} —
                                {{ item.reason }}
                            </p>
                        </div>
                        <a
                            v-if="item.url"
                            :href="item.url"
                            class="inline-flex shrink-0 items-center gap-1 text-xs font-medium hover:underline"
                            >Abrir <ExternalLink class="size-3"
                        /></a>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
