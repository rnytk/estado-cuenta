<script setup>
defineProps({
    coincidencias: { type: Array, required: true },
    hayMas: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    canCancel: { type: Boolean, default: false },
});

const emit = defineEmits(['select', 'cancel']);
</script>

<template>
    <section
        class="mt-8 rounded-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8"
        aria-label="Coincidencias de asociados"
    >
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">COINCIDENCIAS ENCONTRADAS</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-katoki-blue">Selecciona el asociado que deseas consultar.</h2>
            </div>
            <div class="flex items-center gap-3">
                <p class="text-sm text-katoki-gray">{{ coincidencias.length }} resultado(s)</p>
                <button
                    v-if="canCancel"
                    type="button"
                    class="rounded-xl border border-katoki-gray/30 px-3 py-1.5 text-sm font-medium text-katoki-gray transition hover:bg-stone-100 focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                    :disabled="loading"
                    @click="emit('cancel')"
                >
                    Cancelar
                </button>
            </div>
        </div>

        <p v-if="hayMas" class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
            Mostrando los primeros {{ coincidencias.length }} resultados. Si no ves al asociado, escribe nombre y apellido para afinar la búsqueda.
        </p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <button
                v-for="item in coincidencias"
                :key="item.codigo_asociado"
                type="button"
                class="group flex flex-col justify-between rounded-xl border border-katoki-green/30 bg-white p-4 text-left shadow-sm transition hover:border-katoki-lime hover:bg-katoki-lime/10 focus:outline-none focus:ring-4 focus:ring-katoki-lime/30 disabled:cursor-wait disabled:opacity-70"
                :disabled="loading"
                @click="emit('select', item)"
            >
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold tracking-[0.12em] text-katoki-green">ASOCIADO</span>
                        <span class="rounded-full bg-katoki-blue/5 px-2.5 py-0.5 text-xs font-semibold text-katoki-blue">
                            Código: {{ item.codigo_asociado }}
                        </span>
                    </div>

                    <p class="mt-2 font-semibold text-katoki-blue">
                        {{ item.nombre_completo }}
                    </p>

                    <p class="mt-1 text-sm text-katoki-gray">
                        <span class="font-medium text-katoki-forest">DPI:</span> {{ item.dpi || 'Sin registro' }}
                    </p>

                    <p v-if="item.direccion" class="mt-1 truncate text-xs text-katoki-gray">
                        {{ item.direccion }}
                    </p>
                </div>

                <span class="mt-3 block text-sm font-medium text-katoki-forest transition-colors group-hover:text-katoki-blue">
                    Consultar asociado →
                </span>
            </button>
        </div>
    </section>
</template>
