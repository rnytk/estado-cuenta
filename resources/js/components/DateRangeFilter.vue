<script setup>
defineProps({
    cuenta: { type: String, required: true },
    desde: { type: String, default: '' },
    hasta: { type: String, default: '' },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:desde', 'update:hasta', 'submit']);
</script>

<template>
    <section class="mt-12 rounded-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8">
        <p class="text-sm font-semibold tracking-[0.12em] text-katoki-green">RANGO DE FECHAS OPCIONAL</p>
        <h2 class="mt-1 text-2xl font-semibold text-katoki-blue">Cuenta {{ cuenta }}</h2>
        <p class="mt-2 text-sm text-katoki-gray">La tabla completa se carga automáticamente. Selecciona ambas fechas solamente si deseas filtrar el período.</p>

        <form class="mt-6 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end" @submit.prevent="emit('submit')">
            <div>
                <label for="fecha-desde" class="text-sm font-semibold text-katoki-blue">Desde</label>
                <input
                    id="fecha-desde"
                    :value="desde"
                    type="date"
                    class="mt-2 w-full rounded-xl border border-katoki-gray/35 bg-white px-4 py-3 outline-none transition focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30"
                    :disabled="loading"
                    @input="emit('update:desde', $event.target.value)"
                />
            </div>
            <div>
                <label for="fecha-hasta" class="text-sm font-semibold text-katoki-blue">Hasta</label>
                <input
                    id="fecha-hasta"
                    :value="hasta"
                    type="date"
                    class="mt-2 w-full rounded-xl border border-katoki-gray/35 bg-white px-4 py-3 outline-none transition focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30"
                    :disabled="loading"
                    @input="emit('update:hasta', $event.target.value)"
                />
            </div>
            <button
                type="submit"
                class="rounded-xl bg-katoki-green px-5 py-3 font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40 disabled:cursor-wait disabled:opacity-70"
                :disabled="loading"
            >
                {{ loading ? 'Actualizando…' : 'Aplicar rango' }}
            </button>
        </form>
        <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</p>
    </section>
</template>
