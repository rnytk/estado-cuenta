<script setup>
defineProps({
    criterio: { type: String, required: true },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:criterio', 'submit']);
</script>

<template>
    <section class="grid gap-8 lg:grid-cols-[1fr_0.82fr] lg:items-center">
        <div>
            <p class="mb-3 text-sm font-semibold tracking-[0.16em] text-katoki-green">CONSULTA DE ASOCIADO</p>
            <h1 class="max-w-2xl text-4xl font-semibold tracking-tight text-katoki-blue sm:text-5xl">Tus créditos y ahorros cancelados.</h1>
            <p class="mt-5 max-w-xl text-lg leading-8 text-katoki-gray">Busca con código de asociado, DPI o nombre para realizar consultas historicas.</p>
        </div>

        <form class="rounded-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.28)] ring-1 ring-katoki-green/20 sm:p-8" @submit.prevent="emit('submit')">
            <label for="criterio" class="text-sm font-semibold text-katoki-blue">Código de asociado, DPI o nombre</label>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                <input
                    id="criterio"
                    :value="criterio"
                    class="min-w-0 flex-1 rounded-xl border border-katoki-gray/35 bg-white px-4 py-3 text-lg outline-none transition placeholder:text-katoki-gray/60 focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30"
                    placeholder="Ej. 02000808, 1234567890101 o Juan Pérez"
                    autocomplete="off"
                    :disabled="loading"
                    @input="emit('update:criterio', $event.target.value)"
                />
                <button
                    type="submit"
                    class="rounded-xl bg-katoki-green px-5 py-3 font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40 disabled:cursor-wait disabled:opacity-70"
                    :disabled="loading"
                >
                    {{ loading ? 'Buscando…' : 'Buscar asociado' }}
                </button>
            </div>
            <p v-if="error" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</p>
            <p v-else class="mt-3 text-sm text-katoki-gray">El sistema identifica automáticamente si ingresaste código de asociado, DPI o nombre.</p>
        </form>
    </section>
</template>
