<script setup lang="ts">
defineProps<{
    eyebrow: string;
    title: string;
    description?: string;
    align?: 'left' | 'center';
}>();
</script>

<template>
    <div
        :class="
            align === 'center'
                ? 'mx-auto max-w-2xl text-center'
                : 'max-w-2xl text-left'
        "
    >
        <p
            class="text-xs font-semibold tracking-[0.2em] text-cyan-300 uppercase"
        >
            {{ eyebrow }}
        </p>
        <h2
            class="mt-3 text-3xl font-semibold tracking-tight text-white sm:text-4xl"
        >
            {{ title }}
        </h2>
        <p
            v-if="description"
            class="mt-4 text-base leading-relaxed text-slate-400"
        >
            {{ description }}
        </p>
    </div>
</template>
