<script setup lang="ts">
import { computed } from 'vue';
import type { MessageVolumePoint } from '@/types';

const props = defineProps<{
    points: MessageVolumePoint[];
}>();

const width = 720;
const height = 220;
const padding = { top: 18, right: 18, bottom: 34, left: 30 };

const maxCount = computed(() =>
    Math.max(...props.points.map((point) => point.count), 1),
);

const coordinates = computed(() => {
    const chartWidth = width - padding.left - padding.right;
    const chartHeight = height - padding.top - padding.bottom;
    const denominator = Math.max(props.points.length - 1, 1);

    return props.points.map((point, index) => ({
        ...point,
        x: padding.left + (index / denominator) * chartWidth,
        y:
            padding.top +
            chartHeight -
            (point.count / maxCount.value) * chartHeight,
    }));
});

const linePoints = computed(() =>
    coordinates.value.map((point) => `${point.x},${point.y}`).join(' '),
);

const areaPoints = computed(() => {
    if (coordinates.value.length === 0) {
        return '';
    }

    const baseline = height - padding.bottom;
    const first = coordinates.value[0];
    const last = coordinates.value.at(-1) ?? first;

    return `${first.x},${baseline} ${linePoints.value} ${last.x},${baseline}`;
});

function labelVisible(index: number): boolean {
    if (props.points.length <= 8) {
        return true;
    }

    return index === 0 || index === props.points.length - 1 || index % 5 === 0;
}
</script>

<template>
    <div v-if="points.length > 0" class="overflow-x-auto">
        <svg
            :viewBox="`0 0 ${width} ${height}`"
            class="h-auto w-full min-w-[520px]"
            role="img"
            aria-label="Volume de mensagens recebidas por período"
        >
            <line
                v-for="level in 4"
                :key="level"
                :x1="padding.left"
                :x2="width - padding.right"
                :y1="
                    padding.top +
                    ((height - padding.top - padding.bottom) / 4) * (level - 1)
                "
                :y2="
                    padding.top +
                    ((height - padding.top - padding.bottom) / 4) * (level - 1)
                "
                class="stroke-border"
                stroke-dasharray="3 5"
            />
            <polygon :points="areaPoints" class="fill-primary/10" />
            <polyline
                :points="linePoints"
                fill="none"
                class="stroke-primary"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="3"
            />
            <template v-for="(point, index) in coordinates" :key="point.date">
                <circle
                    :cx="point.x"
                    :cy="point.y"
                    r="4"
                    class="fill-background stroke-primary"
                    stroke-width="2"
                >
                    <title>
                        {{ point.label }}: {{ point.count }} mensagens
                    </title>
                </circle>
                <text
                    v-if="labelVisible(index)"
                    :x="point.x"
                    :y="height - 10"
                    text-anchor="middle"
                    class="fill-muted-foreground text-[11px]"
                >
                    {{ point.label }}
                </text>
            </template>
        </svg>
    </div>
    <div
        v-else
        class="grid min-h-48 place-items-center rounded-lg border border-dashed text-sm text-muted-foreground"
    >
        Nenhuma mensagem recebida no período selecionado.
    </div>
</template>
