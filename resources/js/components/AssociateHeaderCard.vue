<script setup>
defineProps({
    asociado: { type: Object, required: true },
    criterio: { type: String, required: true },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:criterio', 'submit']);
</script>

<template>
    <section class="rounded-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-start">
            <div>
                <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">ASOCIADO ENCONTRADO</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-katoki-blue">{{ asociado.nombre_completo }}</h1>
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-katoki-gray">
                    <p><span class="font-semibold text-katoki-forest">Código:</span> {{ asociado.codigo_asociado }}</p>
                    <p><span class="font-semibold text-katoki-forest">DPI:</span> {{ asociado.dpi }}</p>
                </div>
            </div>

            <form class="w-full lg:max-w-md" @submit.prevent="emit('submit')">
                <label for="nuevo-criterio" class="text-sm font-semibold text-katoki-blue">Buscar otro asociado</label>
                <div class="mt-2 flex gap-2">
                    <input
                        id="nuevo-criterio"
                        :value="criterio"
                        class="min-w-0 flex-1 rounded-xl border border-katoki-gray/35 bg-white px-4 py-2.5 outline-none transition placeholder:text-katoki-gray/60 focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30"
                        placeholder="Código, DPI o nombre"
                        autocomplete="off"
                        :disabled="loading"
                        @input="emit('update:criterio', $event.target.value)"
                    />
                    <button
                        type="submit"
                        class="rounded-xl bg-katoki-green px-4 py-2.5 font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40 disabled:cursor-wait disabled:opacity-70"
                        :disabled="loading"
                    >
                        {{ loading ? '…' : 'Buscar' }}
                    </button>
                </div>
                <p v-if="error" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ error }}</p>
            </form>
        </div>
    </section>
</template>
