<script setup>
import AssociateHeaderCard from './AssociateHeaderCard.vue';
import AssociateSearchHero from './AssociateSearchHero.vue';
import CreditStatement from './CreditStatement.vue';
import DateRangeFilter from './DateRangeFilter.vue';
import ProductTabs from './ProductTabs.vue';
import SavingsStatement from './SavingsStatement.vue';
import { useEstadoCuenta } from '../composables/useEstadoCuenta';

const {
    criterio,
    asociado,
    creditos,
    ahorros,
    errorCreditoOracle,
    errorVimacoop,
    apartadoActivo,
    cargandoBusqueda,
    errorBusqueda,
    estadoCredito,
    cargandoCredito,
    errorCredito,
    estadoAhorro,
    cargandoAhorro,
    errorAhorro,
    cuentaAhorroSeleccionada,
    fechaDesde,
    fechaHasta,
    buscarAsociado,
    seleccionarCredito,
    seleccionarAhorro,
    generarEstadoAhorro,
    descargarAhorro,
    descargarCredito,
} = useEstadoCuenta();
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-katoki-blue">
        <header class="border-b border-katoki-forest/20 bg-katoki-blue text-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
                <a href="/" class="flex items-center gap-3" aria-label="Inicio de créditos">
                    <img :src="'/images/logo-katoki-simbolo.png'" alt="Cooperativa Kato-Ki, R.L." class="h-11 w-auto" />
                    <span><b class="block tracking-tight">CRÉDITOS Y AHORROS</b><small class="text-white/70">Portal de consulta historica</small></span>
                </a>
                <span class="hidden rounded-full border border-katoki-lime/60 px-3 py-1 text-xs text-white sm:block">Consulta historica</span>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-6 py-10 sm:py-14">
            <AssociateSearchHero
                v-if="!asociado"
                v-model:criterio="criterio"
                :loading="cargandoBusqueda"
                :error="errorBusqueda"
                @submit="buscarAsociado"
            />

            <template v-else>
                <AssociateHeaderCard
                    v-model:criterio="criterio"
                    :asociado="asociado"
                    :loading="cargandoBusqueda"
                    :error="errorBusqueda"
                    @submit="buscarAsociado"
                />

                <ProductTabs
                    v-model:apartado-activo="apartadoActivo"
                    :creditos="creditos"
                    :ahorros="ahorros"
                    :cargando-credito="cargandoCredito"
                    :cargando-ahorro="cargandoAhorro"
                    :error-credito="errorCredito"
                    :error-credito-oracle="errorCreditoOracle"
                    :error-vimacoop="errorVimacoop"
                    @select-credit="seleccionarCredito"
                    @select-savings="seleccionarAhorro"
                />

                <CreditStatement
                    v-if="apartadoActivo === 'creditos' && estadoCredito"
                    :statement="estadoCredito"
                    @download="descargarCredito"
                />

                <DateRangeFilter
                    v-if="apartadoActivo === 'ahorros' && cuentaAhorroSeleccionada"
                    v-model:desde="fechaDesde"
                    v-model:hasta="fechaHasta"
                    :cuenta="cuentaAhorroSeleccionada"
                    :loading="cargandoAhorro"
                    :error="errorAhorro"
                    @submit="generarEstadoAhorro"
                />

                <SavingsStatement
                    v-if="apartadoActivo === 'ahorros' && estadoAhorro"
                    :statement="estadoAhorro"
                    @download="descargarAhorro"
                />
            </template>
        </main>
    </div>
</template>
