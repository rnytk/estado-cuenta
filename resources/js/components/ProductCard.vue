<script setup>
import { computed } from 'vue';

const props = defineProps({
    eyebrow: { type: String, required: true },
    code: { type: String, required: true },
    statusCode: { type: String, default: '' },
    statusLabels: {
        type: Object,
        default: () => ({ V: 'ACTIVO', A: 'ACTIVO', M: 'NOVACIÓN', C: 'CANCELADO' }),
    },
    actionLabel: { type: String, default: 'Ver estado de cuenta →' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['select']);

const THEMES = {
    active: {
        card: 'border-katoki-green/30 hover:border-katoki-lime hover:bg-katoki-lime/10 focus:ring-katoki-lime/30',
        eyebrow: 'text-katoki-green',
        badge: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        dot: 'bg-emerald-500',
        action: 'text-katoki-forest group-hover:text-katoki-blue',
    },
    warning: {
        card: 'border-amber-200 bg-amber-50/20 hover:border-amber-300 hover:bg-amber-50/60 focus:ring-amber-200/50',
        eyebrow: 'text-amber-700/80',
        badge: 'bg-amber-50 text-amber-700 ring-amber-600/20',
        dot: 'bg-amber-500',
        action: 'text-amber-700 group-hover:text-amber-900',
    },
    closed: {
        card: 'border-rose-200 bg-rose-50/20 hover:border-rose-300 hover:bg-rose-50/60 focus:ring-rose-200/50',
        eyebrow: 'text-rose-700/80',
        badge: 'bg-rose-50 text-rose-700 ring-rose-600/20',
        dot: 'bg-rose-500',
        action: 'text-rose-700 group-hover:text-rose-900',
    },
    neutral: {
        card: 'border-slate-200 hover:border-slate-300 hover:bg-slate-50 focus:ring-slate-200/50',
        eyebrow: 'text-slate-600',
        badge: 'bg-slate-100 text-slate-600 ring-slate-500/20',
        dot: 'bg-slate-400',
        action: 'text-slate-600 group-hover:text-slate-800',
    },
};

const normalizedStatus = computed(() => String(props.statusCode || '').toUpperCase());

const theme = computed(() => {
    if (normalizedStatus.value === 'V' || normalizedStatus.value === 'A') {
        return THEMES.active;
    }

    if (normalizedStatus.value === 'M') {
        return THEMES.warning;
    }

    if (normalizedStatus.value === 'C') {
        return THEMES.closed;
    }

    return THEMES.neutral;
});

const statusText = computed(() => props.statusLabels[normalizedStatus.value] || props.statusCode);
</script>

<template>
    <button
        type="button"
        class="group rounded-xl border bg-white p-4 text-left shadow-sm transition focus:outline-none focus:ring-4 disabled:cursor-wait disabled:opacity-70"
        :class="theme.card"
        :disabled="disabled"
        @click="emit('select')"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="block text-xs font-semibold tracking-[0.12em]" :class="theme.eyebrow">
                {{ eyebrow }}
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="theme.badge">
                <span class="h-1.5 w-1.5 rounded-full" :class="theme.dot"></span>
                {{ statusText }}
            </span>
        </div>

        <span class="mt-2 block font-semibold text-katoki-blue">
            {{ code }}
        </span>

        <span class="mt-3 block text-sm font-medium transition-colors" :class="theme.action">
            {{ actionLabel }}
        </span>
    </button>
</template>
