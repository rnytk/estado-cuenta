<script setup>
import ProductCard from './ProductCard.vue';

defineProps({
    apartadoActivo: { type: String, required: true },
    creditos: { type: Array, required: true },
    ahorros: { type: Array, required: true },
    cargandoCredito: { type: Boolean, default: false },
    cargandoAhorro: { type: Boolean, default: false },
    errorCredito: { type: String, default: '' },
    errorCreditoOracle: { type: String, default: '' },
    errorVimacoop: { type: String, default: '' },
    canViewCredits: { type: Boolean, default: true },
    canViewSavings: { type: Boolean, default: true },
});

const emit = defineEmits(['update:apartadoActivo', 'select-credit', 'select-savings']);
</script>

<template>
    <section class="mt-8" aria-label="Productos del asociado">
        <div class="flex flex-wrap gap-2 border-b border-katoki-green/20">
            <button
                v-if="canViewCredits"
                type="button"
                class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                :class="apartadoActivo === 'creditos' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'"
                @click="emit('update:apartadoActivo', 'creditos')"
            >
                Créditos <span class="ml-1 text-xs opacity-75">{{ creditos.length }}</span>
            </button>
            <button
                v-if="canViewSavings"
                type="button"
                class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                :class="apartadoActivo === 'ahorros' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'"
                @click="emit('update:apartadoActivo', 'ahorros')"
            >
                Ahorros <span class="ml-1 text-xs opacity-75">{{ ahorros.length }}</span>
            </button>
        </div>

        <div class="rounded-b-3xl rounded-tr-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8">
            <div v-if="!canViewCredits && !canViewSavings" class="rounded-2xl border border-dashed border-katoki-green/40 bg-katoki-forest/5 px-6 py-10 text-center">
                <p class="font-semibold text-katoki-blue">Sin módulos habilitados</p>
                <p class="mt-1 text-sm text-katoki-gray">Tu usuario no tiene permisos para consultar créditos ni ahorros.</p>
            </div>

            <template v-else-if="apartadoActivo === 'creditos' && canViewCredits">
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">CRÉDITOS</p>
                        <h2 class="mt-2 text-2xl font-semibold tracking-tight text-katoki-blue">Selecciona el crédito que deseas consultar.</h2>
                    </div>
                    <p class="text-sm text-katoki-gray">{{ creditos.length }} encontrado(s)</p>
                </div>

                <p v-if="errorCreditoOracle" class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800" role="alert">{{ errorCreditoOracle }}</p>

                <div v-if="creditos.length" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <ProductCard
                        v-for="credito in creditos"
                        :key="`${credito.origen}-${credito.codigo_credito}`"
                        eyebrow="CRÉDITO"
                        :code="credito.codigo_credito"
                        :status-code="credito.estado_credito"
                        :disabled="cargandoCredito"
                        @select="emit('select-credit', credito)"
                    />
                </div>
                <div v-else class="mt-6 rounded-2xl border border-dashed border-katoki-green/40 bg-katoki-forest/5 px-6 py-10 text-center">
                    <p class="font-semibold text-katoki-blue">No hay créditos registrados</p>
                    <p class="mt-1 text-sm text-katoki-gray">Este asociado no tiene créditos disponibles para consultar.</p>
                </div>
                <p v-if="errorCredito" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ errorCredito }}</p>
            </template>

            <template v-else-if="canViewSavings">
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">AHORROS</p>
                        <h2 class="mt-2 text-2xl font-semibold tracking-tight text-katoki-blue">Selecciona la cuenta que deseas consultar.</h2>
                    </div>
                    <p class="text-sm text-katoki-gray">{{ ahorros.length }} encontrado(s)</p>
                </div>

                <p v-if="errorVimacoop" class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800" role="alert">{{ errorVimacoop }}</p>

                <div v-if="ahorros.length" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <ProductCard
                        v-for="ahorro in ahorros"
                        :key="`${ahorro.origen}-${ahorro.codigo_ahorro}`"
                        :eyebrow="(ahorro.tipo_cuenta || 'AHORRO').toUpperCase()"
                        :code="ahorro.codigo_ahorro"
                        :status-code="ahorro.estado_ahorro"
                        action-label="Ver tabla completa →"
                        :disabled="cargandoAhorro"
                        @select="emit('select-savings', ahorro)"
                    />
                </div>
                <div v-else class="mt-6 rounded-2xl border border-dashed border-katoki-green/40 bg-katoki-forest/5 px-6 py-10 text-center">
                    <p class="font-semibold text-katoki-blue">No hay cuentas de ahorro</p>
                    <p class="mt-1 text-sm text-katoki-gray">Este asociado no tiene cuentas de ahorro registradas.</p>
                </div>
            </template>
        </div>
    </section>
</template>
