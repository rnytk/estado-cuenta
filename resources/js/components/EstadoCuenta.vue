<script setup>
import { computed, nextTick, ref } from 'vue';

const criterio = ref('');
const asociado = ref(null);
const creditos = ref([]);
const ahorros = ref([]);
const errorCreditoOracle = ref('');
const errorVimacoop = ref('');
const apartadoActivo = ref('creditos');
const cargandoBusqueda = ref(false);
const errorBusqueda = ref('');
const estadoCredito = ref(null);
const cargandoCredito = ref(false);
const errorCredito = ref('');
const origenCreditoSeleccionado = ref('sqlsrv');
const estadoAhorro = ref(null);
const cargandoAhorro = ref(false);
const errorAhorro = ref('');
const cuentaAhorroSeleccionada = ref(null);
const origenAhorroSeleccionado = ref('sqlsrv');
const fechaDesde = ref('');
const fechaHasta = ref('');

const money = new Intl.NumberFormat('es-GT', {
    style: 'currency',
    currency: 'GTQ',
    minimumFractionDigits: 2,
});

const fecha = new Intl.DateTimeFormat('es-GT', {
    day: '2-digit', month: 'short', year: 'numeric',
});

const criterioLimpio = computed(() => criterio.value.trim());

function formatMoney(value) {
    return money.format(Number(value || 0));
}

function formatDate(value) {
    if (!value) {
        return '—';
    }

    const dateValue = String(value).trim();
    const normalizedDate = /^\d{4}-\d{2}-\d{2}$/.test(dateValue)
        ? `${dateValue}T00:00:00`
        : dateValue.replace(' ', 'T');
    const parsedDate = new Date(normalizedDate);

    return Number.isNaN(parsedDate.valueOf()) ? dateValue : fecha.format(parsedDate);
}

async function desplazarAlReporte(id) {
    await nextTick();

    document.getElementById(id)?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    });
}

function limpiarReportes() {
    estadoCredito.value = null;
    errorCredito.value = '';
    origenCreditoSeleccionado.value = 'sqlsrv';
    estadoAhorro.value = null;
    errorAhorro.value = '';
    cuentaAhorroSeleccionada.value = null;
    origenAhorroSeleccionado.value = 'sqlsrv';
    fechaDesde.value = '';
    fechaHasta.value = '';
}

async function buscarAsociado() {
    errorBusqueda.value = '';
    limpiarReportes();

    if (!criterioLimpio.value) {
        errorBusqueda.value = 'Ingresa un código de asociado o DPI para continuar.';
        return;
    }

    cargandoBusqueda.value = true;
    try {
        const params = new URLSearchParams({ criterio: criterioLimpio.value });
        const response = await fetch(`/api/asociados/buscar?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.message || 'No fue posible encontrar al asociado.');
        }

        asociado.value = data.asociado;
        creditos.value = data.creditos || [];
        errorCreditoOracle.value = data.credito_error || '';
        ahorros.value = data.ahorros || [];
        errorVimacoop.value = data.vimacoop_error || '';
        apartadoActivo.value = 'creditos';
    } catch (exception) {
        asociado.value = null;
        creditos.value = [];
        errorCreditoOracle.value = '';
        ahorros.value = [];
        errorVimacoop.value = '';
        errorBusqueda.value = exception.message;
    } finally {
        cargandoBusqueda.value = false;
    }
}

async function seleccionarCredito(credito) {
    errorCredito.value = '';
    estadoCredito.value = null;
    apartadoActivo.value = 'creditos';
    origenCreditoSeleccionado.value = credito.origen || 'sqlsrv';
    cargandoCredito.value = true;

    try {
        const endpoint = origenCreditoSeleccionado.value === 'oracle'
            ? `/api/vimacoop/creditos/${encodeURIComponent(credito.codigo_credito)}/estado-cuenta`
            : `/api/creditos/${encodeURIComponent(credito.codigo_credito)}/estado-cuenta`;
        const response = await fetch(endpoint, {
            headers: { Accept: 'application/json' },
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.message || 'No fue posible generar el estado de cuenta del crédito.');
        }

        estadoCredito.value = {
            ...data,
            origen: origenCreditoSeleccionado.value,
        };
        await desplazarAlReporte('estado-credito');
    } catch (exception) {
        errorCredito.value = exception.message;
    } finally {
        cargandoCredito.value = false;
    }
}

async function seleccionarAhorro(ahorro) {
    errorAhorro.value = '';
    estadoAhorro.value = null;
    apartadoActivo.value = 'ahorros';
    cuentaAhorroSeleccionada.value = ahorro.codigo_ahorro;
    origenAhorroSeleccionado.value = ahorro.origen || 'sqlsrv';
    fechaDesde.value = '';
    fechaHasta.value = '';

    await generarEstadoAhorro();
}

async function generarEstadoAhorro() {
    errorAhorro.value = '';
    estadoAhorro.value = null;

    if (!cuentaAhorroSeleccionada.value) {
        errorAhorro.value = 'Selecciona una cuenta de ahorro para generar el estado de cuenta.';
        return;
    }

    if ((fechaDesde.value && !fechaHasta.value) || (!fechaDesde.value && fechaHasta.value)) {
        errorAhorro.value = 'Para filtrar por período, selecciona ambas fechas: Desde y Hasta.';
        return;
    }

    if (fechaDesde.value && fechaHasta.value && fechaHasta.value < fechaDesde.value) {
        errorAhorro.value = 'La fecha Hasta debe ser igual o posterior a la fecha Desde.';
        return;
    }

    cargandoAhorro.value = true;

    try {
        const params = new URLSearchParams();

        if (fechaDesde.value && fechaHasta.value) {
            params.set('desde', fechaDesde.value);
            params.set('hasta', fechaHasta.value);
        }

        const queryString = params.toString();
        const basePath = origenAhorroSeleccionado.value === 'oracle'
            ? `/api/vimacoop/${encodeURIComponent(cuentaAhorroSeleccionada.value)}/estado-cuenta`
            : `/api/ahorros/${encodeURIComponent(cuentaAhorroSeleccionada.value)}/estado-cuenta`;
        const response = await fetch(`${basePath}${queryString ? `?${queryString}` : ''}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.message || 'No fue posible generar el estado de cuenta del ahorro.');
        }

        estadoAhorro.value = {
            ...data,
            origen: origenAhorroSeleccionado.value,
        };
        await desplazarAlReporte('estado-ahorro');
    } catch (exception) {
        errorAhorro.value = exception.message;
    } finally {
        cargandoAhorro.value = false;
    }
}

function descargarAhorro() {
    if (!estadoAhorro.value) {
        return;
    }

    const params = new URLSearchParams();

    if (fechaDesde.value && fechaHasta.value) {
        params.set('desde', fechaDesde.value);
        params.set('hasta', fechaHasta.value);
    }

    const queryString = params.toString();
    const pdfBasePath = (estadoAhorro.value.origen || origenAhorroSeleccionado.value) === 'oracle'
        ? `/vimacoop/${encodeURIComponent(estadoAhorro.value.cuenta)}/estado-cuenta.pdf`
        : `/ahorros/${encodeURIComponent(estadoAhorro.value.cuenta)}/estado-cuenta.pdf`;
    window.location.assign(`${pdfBasePath}${queryString ? `?${queryString}` : ''}`);
}

function descargarCredito() {
    if (estadoCredito.value) {
        const pdfPath = (estadoCredito.value.origen || origenCreditoSeleccionado.value) === 'oracle'
            ? `/vimacoop/creditos/${encodeURIComponent(estadoCredito.value.credito)}/estado-cuenta.pdf`
            : `/creditos/${encodeURIComponent(estadoCredito.value.credito)}/estado-cuenta.pdf`;
        window.location.assign(pdfPath);
    }
}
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
            <section v-if="!asociado" class="grid gap-8 lg:grid-cols-[1fr_0.82fr] lg:items-center">
                <div>
                    <p class="mb-3 text-sm font-semibold tracking-[0.16em] text-katoki-green">CONSULTA DE ASOCIADO</p>
                    <h1 class="max-w-2xl text-4xl font-semibold tracking-tight text-katoki-blue sm:text-5xl">Tus créditos y ahorros cancelados.</h1>
                    <p class="mt-5 max-w-xl text-lg leading-8 text-katoki-gray">Busca con código de asociado o DPI para realizar consultas historicas.</p>
                </div>

                <form class="rounded-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.28)] ring-1 ring-katoki-green/20 sm:p-8" @submit.prevent="buscarAsociado">
                    <label for="criterio" class="text-sm font-semibold text-katoki-blue">Código de asociado o DPI</label>
                    <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                        <input id="criterio" v-model="criterio" class="min-w-0 flex-1 rounded-xl border border-katoki-gray/35 bg-white px-4 py-3 text-lg outline-none transition placeholder:text-katoki-gray/60 focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30" placeholder="Ej. 02000808 o 1234567890101" autocomplete="off" :disabled="cargandoBusqueda" />
                        <button type="submit" class="rounded-xl bg-katoki-green px-5 py-3 font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40 disabled:cursor-wait disabled:opacity-70" :disabled="cargandoBusqueda">
                            {{ cargandoBusqueda ? 'Buscando…' : 'Buscar asociado' }}
                        </button>
                    </div>
                    <p v-if="errorBusqueda" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ errorBusqueda }}</p>
                    <p v-else class="mt-3 text-sm text-katoki-gray">El sistema identifica automáticamente si ingresaste código de asociado o DPI.</p>
                </form>
            </section>

            <template v-else>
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

                        <form class="w-full lg:max-w-md" @submit.prevent="buscarAsociado">
                            <label for="nuevo-criterio" class="text-sm font-semibold text-katoki-blue">Buscar otro asociado</label>
                            <div class="mt-2 flex gap-2">
                                <input id="nuevo-criterio" v-model="criterio" class="min-w-0 flex-1 rounded-xl border border-katoki-gray/35 bg-white px-4 py-2.5 outline-none transition placeholder:text-katoki-gray/60 focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30" placeholder="Código o DPI" autocomplete="off" :disabled="cargandoBusqueda" />
                                <button type="submit" class="rounded-xl bg-katoki-green px-4 py-2.5 font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40 disabled:cursor-wait disabled:opacity-70" :disabled="cargandoBusqueda">
                                    {{ cargandoBusqueda ? '…' : 'Buscar' }}
                                </button>
                            </div>
                            <p v-if="errorBusqueda" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ errorBusqueda }}</p>
                        </form>
                    </div>
                </section>

                <section class="mt-8" aria-label="Productos del asociado">
                    <div class="flex flex-wrap gap-2 border-b border-katoki-green/20">
                        <button type="button" class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30" :class="apartadoActivo === 'creditos' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'" @click="apartadoActivo = 'creditos'">
                            Créditos <span class="ml-1 text-xs opacity-75">{{ creditos.length }}</span>
                        </button>
                        <button type="button" class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30" :class="apartadoActivo === 'ahorros' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'" @click="apartadoActivo = 'ahorros'">
                            Ahorros <span class="ml-1 text-xs opacity-75">{{ ahorros.length }}</span>
                        </button>
                    </div>

                    <div class="rounded-b-3xl rounded-tr-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8">
                        <template v-if="apartadoActivo === 'creditos'">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                                <div>
                                    <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">CRÉDITOS</p>
                                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-katoki-blue">Selecciona el crédito que deseas consultar.</h2>
                                </div>
                                <p class="text-sm text-katoki-gray">{{ creditos.length }} encontrado(s)</p>
                            </div>

                            <p v-if="errorCreditoOracle" class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800" role="alert">{{ errorCreditoOracle }}</p>

                           <div v-if="creditos.length" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <button
                                v-for="credito in creditos"
                                :key="`${credito.origen}-${credito.codigo_credito}`"
                                type="button"
                                class="group rounded-xl border bg-white p-4 text-left shadow-sm transition focus:outline-none focus:ring-4 disabled:cursor-wait disabled:opacity-70"
                                :class="{
                                    'border-katoki-green/30 hover:border-katoki-lime hover:bg-katoki-lime/10 focus:ring-katoki-lime/30': credito.estado_credito?.toUpperCase() === 'V',
                                    'border-amber-200 bg-amber-50/20 hover:border-amber-300 hover:bg-amber-50/60 focus:ring-amber-200/50': credito.estado_credito?.toUpperCase() === 'M',
                                    'border-rose-200 bg-rose-50/20 hover:border-rose-300 hover:bg-rose-50/60 focus:ring-rose-200/50': credito.estado_credito?.toUpperCase() === 'C',
                                    'border-slate-200 hover:border-slate-300 hover:bg-slate-50 focus:ring-slate-200/50': !['V', 'R', 'C'].includes(credito.estado_credito?.toUpperCase())
                                }"
                                :disabled="cargandoCredito"
                                @click="seleccionarCredito(credito)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span
                                        class="block text-xs font-semibold tracking-[0.12em]"
                                        :class="{
                                            'text-katoki-green': credito.estado_credito?.toUpperCase() === 'V',
                                            'text-amber-700/80': credito.estado_credito?.toUpperCase() === 'M',
                                            'text-rose-700/80': credito.estado_credito?.toUpperCase() === 'C',
                                            'text-slate-600': !['V', 'R', 'C'].includes(credito.estado_credito?.toUpperCase())
                                        }"
                                    >
                                        CRÉDITO
                                    </span>

                                    <!-- Badge elegante de estado -->
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20': credito.estado_credito?.toUpperCase() === 'V',
                                            'bg-amber-50 text-amber-700 ring-amber-600/20': credito.estado_credito?.toUpperCase() === 'M',
                                            'bg-rose-50 text-rose-700 ring-rose-600/20': credito.estado_credito?.toUpperCase() === 'C',
                                            'bg-slate-100 text-slate-600 ring-slate-500/20': !['V', 'R', 'C'].includes(credito.estado_credito?.toUpperCase())
                                        }"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="{
                                                'bg-emerald-500': credito.estado_credito?.toUpperCase() === 'V',
                                                'bg-amber-500': credito.estado_credito?.toUpperCase() === 'M',
                                                'bg-rose-500': credito.estado_credito?.toUpperCase() === 'C',
                                                'bg-slate-400': !['V', 'R', 'C'].includes(credito.estado_credito?.toUpperCase())
                                            }"
                                        ></span>
                                        {{
                                            credito.estado_credito?.toUpperCase() === 'V'
                                                ? 'ACTIVO'
                                                : credito.estado_credito?.toUpperCase() === 'M'
                                                ? 'NOVACIÓN'
                                                : credito.estado_credito?.toUpperCase() === 'C'
                                                ? 'CANCELADO'
                                                : credito.estado_credito
                                        }}
                                    </span>
                                </div>

                                <span class="mt-2 block font-semibold text-katoki-blue">
                                    {{ credito.codigo_credito }}
                                </span>

                                <span
                                    class="mt-3 block text-sm font-medium transition-colors"
                                    :class="{
                                        'text-katoki-forest group-hover:text-katoki-blue': credito.estado_credito?.toUpperCase() === 'V',
                                        'text-amber-700 group-hover:text-amber-900': credito.estado_credito?.toUpperCase() === 'M',
                                        'text-rose-700 group-hover:text-rose-900': credito.estado_credito?.toUpperCase() === 'C',
                                        'text-slate-600 group-hover:text-slate-800': !['V', 'R', 'C'].includes(credito.estado_credito?.toUpperCase())
                                    }"
                                >
                                    Ver estado de cuenta →
                                </span>
                            </button>
                        </div>
                            <div v-else class="mt-6 rounded-2xl border border-dashed border-katoki-green/40 bg-katoki-forest/5 px-6 py-10 text-center">
                                <p class="font-semibold text-katoki-blue">No hay créditos cancelados</p>
                                <p class="mt-1 text-sm text-katoki-gray">Este asociado no tiene créditos con estado C.</p>
                            </div>
                            <p v-if="errorCredito" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ errorCredito }}</p>
                        </template>

                        <template v-else>
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                                <div>
                                    <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">AHORROS</p>
                                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-katoki-blue">Selecciona la cuenta que deseas consultar.</h2>
                                </div>
                                <p class="text-sm text-katoki-gray">{{ ahorros.length }} encontrado(s)</p>
                            </div>

                            <p v-if="errorVimacoop" class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800" role="alert">{{ errorVimacoop }}</p>

                           <div v-if="ahorros.length" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                <button
                                    v-for="ahorro in ahorros"
                                    :key="`${ahorro.origen}-${ahorro.codigo_ahorro}`"
                                    type="button"
                                    class="group rounded-xl border bg-white p-4 text-left shadow-sm transition focus:outline-none focus:ring-4 disabled:cursor-wait disabled:opacity-70"
                                    :class="{
                                        'border-katoki-green/30 hover:border-katoki-lime hover:bg-katoki-lime/10 focus:ring-katoki-lime/30': ahorro.estado_ahorro?.toUpperCase() === 'A',
                                        'border-rose-200 bg-rose-50/20 hover:border-rose-300 hover:bg-rose-50/60 focus:ring-rose-200/50': ahorro.estado_ahorro?.toUpperCase() === 'C',
                                        'border-slate-200 hover:border-slate-300 hover:bg-slate-50 focus:ring-slate-200/50': !['A', 'C'].includes(ahorro.estado_ahorro?.toUpperCase())
                                    }"
                                    :disabled="cargandoAhorro"
                                    @click="seleccionarAhorro(ahorro)"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="block text-xs font-semibold tracking-[0.12em]"
                                            :class="{
                                                'text-katoki-green': ahorro.estado_ahorro?.toUpperCase() === 'A',
                                                'text-rose-700/80': ahorro.estado_ahorro?.toUpperCase() === 'C',
                                                'text-slate-600': !['A', 'C'].includes(ahorro.estado_ahorro?.toUpperCase())
                                            }"
                                        >
                                            {{ ahorro.tipo_cuenta?.toUpperCase() }}
                                        </span>

                                        <!-- Badge elegante de estado -->
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                            :class="{
                                                'bg-emerald-50 text-emerald-700 ring-emerald-600/20': ahorro.estado_ahorro?.toUpperCase() === 'A',
                                                'bg-rose-50 text-rose-700 ring-rose-600/20': ahorro.estado_ahorro?.toUpperCase() === 'C',
                                                'bg-slate-100 text-slate-600 ring-slate-500/20': !['A', 'C'].includes(ahorro.estado_ahorro?.toUpperCase())
                                            }"
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="{
                                                    'bg-emerald-500': ahorro.estado_ahorro?.toUpperCase() === 'A',
                                                    'bg-rose-500': ahorro.estado_ahorro?.toUpperCase() === 'C',
                                                    'bg-slate-400': !['A', 'C'].includes(ahorro.estado_ahorro?.toUpperCase())
                                                }"
                                            ></span>
                                            {{
                                                ahorro.estado_ahorro?.toUpperCase() === 'A'
                                                    ? 'ACTIVO'
                                                    : ahorro.estado_ahorro?.toUpperCase() === 'C'
                                                    ? 'CANCELADO'
                                                    : ahorro.estado_ahorro
                                            }}
                                        </span>
                                    </div>

                                    <span class="mt-2 block font-semibold text-katoki-blue">
                                        {{ ahorro.codigo_ahorro }}
                                    </span>

                                    <span
                                        class="mt-3 block text-sm font-medium transition-colors"
                                        :class="{
                                            'text-katoki-forest group-hover:text-katoki-blue': ahorro.estado_ahorro?.toUpperCase() === 'A',
                                            'text-rose-700 group-hover:text-rose-900': ahorro.estado_ahorro?.toUpperCase() === 'C',
                                            'text-slate-600 group-hover:text-slate-800': !['A', 'C'].includes(ahorro.estado_ahorro?.toUpperCase())
                                        }"
                                    >
                                        Ver tabla completa →
                                    </span>
                                </button>
                            </div>
                            <div v-else class="mt-6 rounded-2xl border border-dashed border-katoki-green/40 bg-katoki-forest/5 px-6 py-10 text-center">
                                <p class="font-semibold text-katoki-blue">No hay cuentas de ahorro</p>
                                <p class="mt-1 text-sm text-katoki-gray">Este asociado no tiene cuentas de ahorro registradas.</p>
                            </div>
                        </template>
                    </div>
                </section>

                <section id="estado-credito" v-if="apartadoActivo === 'creditos' && estadoCredito" class="mt-12 scroll-mt-6 overflow-hidden rounded-xl border border-[#C5C6D0] bg-white shadow-sm" aria-live="polite">
                    <!-- Barra institucional superior -->
                    <div class="grid h-2 grid-cols-12">
                        <div class="col-span-9 bg-[#071d49]"></div>
                        <div class="col-span-3 bg-[#4c8c2b]"></div>
                    </div>

                    <div class="flex flex-col gap-6 p-6 sm:p-8">
                        <!-- Encabezado del documento -->
                        <header class="flex flex-col justify-between gap-4 border-b border-[#C5C6D0] pb-6 md:flex-row md:items-center">
                            <div class="flex items-center gap-4">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-[#EBF5E6]" aria-hidden="true">
                                    <img :src="'/images/logo-katoki-simbolo.png'" alt="Cooperativa Kato-Ki, R.L." class="h-10 w-auto" />
                                </div>
                                <div class="flex flex-col gap-1">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#1D5200]">Cooperativa de Ahorro y Crédito</span>
                                    <h2 class="text-2xl font-bold tracking-tight text-[#071d49]">COOPERATIVA KATO-KI, R.L.</h2>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5 md:items-end">
                                <div class="flex flex-wrap items-center gap-2 md:justify-end">
                                    <span class="inline-flex w-fit items-center rounded bg-[#EEF0FF] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#071d49]">
                                        Estado de Cuenta de Crédito
                                    </span>
                                    <button
                                        v-if="estadoCredito.pagos.length"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#4c8c2b] bg-white px-3 py-1.5 text-xs font-bold text-[#1D5200] transition hover:bg-[#EBF5E6] focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                                        type="button"
                                        @click="descargarCredito"
                                    >
                                        <span aria-hidden="true">↓</span> Descargar PDF
                                    </button>
                                </div>
                                <p class="text-lg font-semibold text-[#1B1B1F]">KATOKI, R.L.</p>
                                <p class="text-xs text-[#44464F] tabular-nums">Emitido el {{ estadoCredito.fecha_emision }}</p>
                            </div>
                        </header>

                        <!-- Bloque de datos del asociado y resumen del crédito -->
                        <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-12">
                            <!-- Datos del asociado y crédito -->
                            <article class="flex h-full flex-col justify-between gap-4 rounded-xl border border-[#C5C6D0] bg-[#F5F3F7] p-6 lg:col-span-7">
                                <div class="flex items-center justify-between gap-2 border-b border-[#C5C6D0] pb-2.5">
                                    <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">Datos del Asociado y Crédito</h3>
                                    <span class="inline-flex items-center rounded bg-[#EBF5E6] px-2.5 py-0.5 text-[11px] font-bold text-[#1D5200]">
                                        Crédito {{ estadoCredito.credito }}
                                    </span>
                                </div>

                                <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-12">
                                    <div class="flex flex-col gap-0.5 sm:col-span-12">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Nombre Cliente(a)</dt>
                                        <dd class="text-base font-bold text-[#1B1B1F]">{{ estadoCredito.cliente }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5 sm:col-span-6">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Código del Crédito</dt>
                                        <dd class="font-mono text-sm text-[#1B1B1F] tabular-nums">{{ estadoCredito.credito }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5 sm:col-span-6">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Fecha de Desembolso</dt>
                                        <dd class="font-mono text-sm text-[#1B1B1F] tabular-nums">{{ estadoCredito.fecha_desembolso ? formatDate(estadoCredito.fecha_desembolso) : 'No disponible' }}</dd>
                                    </div>
                                </dl>
                            </article>

                            <!-- Resumen de pagos -->
                            <article class="flex h-full flex-col justify-between gap-4 rounded-xl bg-[#071d49] p-6 text-white lg:col-span-5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex flex-col gap-1">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#EEF0FF]">Total Pagado</span>
                                        <p class="text-3xl font-bold tracking-tight text-white tabular-nums sm:text-4xl">{{ formatMoney(estadoCredito.resumen.total_pagado) }}</p>
                                    </div>
                                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#4c8c2b] text-white" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M21 7H5V5h16v2zm0 2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-3 6.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z"/></svg>
                                    </span>
                                </div>

                                <dl class="grid grid-cols-3 gap-3 border-t border-[#757780] pt-3">
                                    <div class="flex flex-col gap-0.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Capital</dt>
                                        <dd class="font-mono text-xs font-semibold text-white tabular-nums">{{ formatMoney(estadoCredito.resumen.capital) }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Interés</dt>
                                        <dd class="font-mono text-xs font-semibold text-white tabular-nums">{{ formatMoney(estadoCredito.resumen.interes) }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Mora</dt>
                                        <dd class="font-mono text-xs font-semibold text-white tabular-nums">{{ formatMoney(estadoCredito.resumen.mora) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>

                        <!-- Detalle de pagos -->
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                <div class="flex items-center gap-2">
                                    <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-[#4c8c2b]" aria-hidden="true"></span>
                                    <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">Detalle de Pagos</h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-[#44464F] tabular-nums">
                                    <span>{{ estadoCredito.resumen.cantidad_pagos }} pagos registrados</span>
                                    <span aria-hidden="true">·</span>
                                    <span>Cifras expresadas en Quetzales (Q)</span>
                                </div>
                            </div>

                            <div v-if="estadoCredito.pagos.length" class="w-full overflow-x-auto rounded-xl border border-[#C5C6D0] bg-white">
                                <table class="w-full border-collapse text-left">
                                    <thead class="bg-[#071d49] text-white">
                                        <tr>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">No.</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Fecha</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Comprobante</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Capital</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Interés</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Mora</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Total pagado</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#C5C6D0]">
                                        <tr v-for="(pago, index) in estadoCredito.pagos" :key="`${pago.pago_numero}-${pago.fecha_pago}-${index}`" class="transition-colors odd:bg-white even:bg-[#F5F3F7] hover:bg-[#EEF0FF]">
                                            <td class="px-4 py-2.5 font-mono text-xs font-medium text-[#071d49] tabular-nums">#{{ pago.numero_pago ?? index + 1 }}</td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatDate(pago.fecha_pago) }}</td>
                                            <td class="px-4 py-2.5">
                                                <span class="inline-flex items-center rounded bg-[#EEF0FF] px-2 py-0.5 text-[11px] font-bold text-[#071d49]">
                                                    {{ pago.pago_numero || '—' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatMoney(pago.capital) }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatMoney(pago.interes) }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatMoney(pago.mora) }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-[#071d49] tabular-nums">{{ formatMoney(pago.total_pago) }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="border-t-2 border-[#071d49] bg-[#EEF0FF]">
                                        <tr>
                                            <td colspan="3" class="px-4 py-3 text-sm font-bold uppercase tracking-wider text-[#071d49]">Total</td>
                                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-[#071d49] tabular-nums">{{ formatMoney(estadoCredito.resumen.capital) }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-[#071d49] tabular-nums">{{ formatMoney(estadoCredito.resumen.interes) }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-[#071d49] tabular-nums">{{ formatMoney(estadoCredito.resumen.mora) }}</td>
                                            <td class="px-4 py-3 text-right text-base font-bold text-[#071d49] tabular-nums">{{ formatMoney(estadoCredito.resumen.total_pagado) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div v-else class="rounded-xl border border-dashed border-[#C5C6D0] bg-[#F5F3F7] px-6 py-12 text-center">
                                <p class="text-lg font-semibold text-[#071d49]">No hay pagos registrados</p>
                                <p class="mt-1 text-sm text-[#44464F]">El crédito seleccionado no tiene movimientos que cumplan los criterios del reporte.</p>
                            </div>
                        </div>

                        <!-- Pie de documento -->
                        <footer class="flex flex-col justify-between gap-2 border-t border-[#C5C6D0] pt-4 text-xs text-[#44464F] sm:flex-row sm:items-center">
                            <p>Documento generado electrónicamente · Emitido el {{ estadoCredito.fecha_emision }}</p>
                            <p>Cooperativa Kato-Ki, R.L. · Uso informativo para el asociado</p>
                        </footer>
                    </div>
                </section>

                <section v-if="apartadoActivo === 'ahorros' && cuentaAhorroSeleccionada" class="mt-12 rounded-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8">
                    <p class="text-sm font-semibold tracking-[0.12em] text-katoki-green">RANGO DE FECHAS OPCIONAL</p>
                    <h2 class="mt-1 text-2xl font-semibold text-katoki-blue">Cuenta {{ cuentaAhorroSeleccionada }}</h2>
                    <p class="mt-2 text-sm text-katoki-gray">La tabla completa se carga automáticamente. Selecciona ambas fechas solamente si deseas filtrar el período.</p>

                    <form class="mt-6 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end" @submit.prevent="generarEstadoAhorro">
                        <div>
                            <label for="fecha-desde" class="text-sm font-semibold text-katoki-blue">Desde</label>
                            <input id="fecha-desde" v-model="fechaDesde" type="date" class="mt-2 w-full rounded-xl border border-katoki-gray/35 bg-white px-4 py-3 outline-none transition focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30" :disabled="cargandoAhorro" />
                        </div>
                        <div>
                            <label for="fecha-hasta" class="text-sm font-semibold text-katoki-blue">Hasta</label>
                            <input id="fecha-hasta" v-model="fechaHasta" type="date" class="mt-2 w-full rounded-xl border border-katoki-gray/35 bg-white px-4 py-3 outline-none transition focus:border-katoki-green focus:ring-4 focus:ring-katoki-lime/30" :disabled="cargandoAhorro" />
                        </div>
                        <button type="submit" class="rounded-xl bg-katoki-green px-5 py-3 font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40 disabled:cursor-wait disabled:opacity-70" :disabled="cargandoAhorro">
                            {{ cargandoAhorro ? 'Actualizando…' : 'Aplicar rango' }}
                        </button>
                    </form>
                    <p v-if="errorAhorro" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ errorAhorro }}</p>
                </section>

                <section id="estado-ahorro" v-if="apartadoActivo === 'ahorros' && estadoAhorro" class="mt-12 scroll-mt-6 overflow-hidden rounded-xl border border-[#C5C6D0] bg-white shadow-sm" aria-live="polite">
                    <!-- Barra institucional superior -->
                    <div class="grid h-2 grid-cols-12">
                        <div class="col-span-9 bg-[#071d49]"></div>
                        <div class="col-span-3 bg-[#4c8c2b]"></div>
                    </div>

                    <div class="flex flex-col gap-6 p-6 sm:p-8">
                        <!-- Encabezado del documento -->
                        <header class="flex flex-col justify-between gap-4 border-b border-[#C5C6D0] pb-6 md:flex-row md:items-center">
                            <div class="flex items-center gap-4">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-[#EBF5E6]" aria-hidden="true">
                                    <img :src="'/images/logo-katoki-simbolo.png'" alt="Cooperativa Kato-Ki, R.L." class="h-10 w-auto" />
                                </div>
                                <div class="flex flex-col gap-1">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#1D5200]">Cooperativa de Ahorro y Crédito</span>
                                    <h2 class="text-2xl font-bold tracking-tight text-[#071d49]">COOPERATIVA KATO-KI, R.L.</h2>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5 md:items-end">
                                <div class="flex flex-wrap items-center gap-2 md:justify-end">
                                    <span class="inline-flex w-fit items-center rounded bg-[#EEF0FF] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#071d49]">
                                        Estado de Cuenta de Ahorro
                                    </span>
                                    <button
                                        v-if="estadoAhorro.movimientos.length"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#4c8c2b] bg-white px-3 py-1.5 text-xs font-bold text-[#1D5200] transition hover:bg-[#EBF5E6] focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                                        type="button"
                                        @click="descargarAhorro"
                                    >
                                        <span aria-hidden="true">↓</span> Descargar PDF
                                    </button>
                                </div>
                                <p class="text-lg font-semibold text-[#1B1B1F]">{{ estadoAhorro.descripcion || 'KATOKI, R.L.' }}</p>
                                <p class="text-xs text-[#44464F] tabular-nums">
                                    Periodo: {{ estadoAhorro.fecha_desde && estadoAhorro.fecha_hasta ? `${formatDate(estadoAhorro.fecha_desde)} al ${formatDate(estadoAhorro.fecha_hasta)}` : 'Todos los movimientos' }}
                                </p>
                            </div>
                        </header>

                        <!-- Bloque de datos del asociado y resumen de cuenta -->
                        <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-12">
                            <!-- Datos del asociado -->
                            <article class="flex h-full flex-col justify-between gap-4 rounded-xl border border-[#C5C6D0] bg-[#F5F3F7] p-6 lg:col-span-7">
                                <div class="flex items-center justify-between gap-2 border-b border-[#C5C6D0] pb-2.5">
                                    <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">Datos del Asociado</h3>
                                    <span
                                        role="status"
                                        class="inline-flex items-center gap-1 rounded px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="(estadoAhorro.estado_ahorro || 'A').toUpperCase() === 'C' ? 'bg-[#FFDAD6] text-[#93000A]' : 'bg-[#EBF5E6] text-[#1D5200]'"
                                    >
                                        {{ (estadoAhorro.estado_ahorro || 'A').toUpperCase() === 'C' ? 'Cuenta Cancelada' : 'Cuenta Activa' }}
                                    </span>
                                </div>

                                <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-12">
                                    <div class="flex flex-col gap-0.5 sm:col-span-8">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Nombre Cliente(a)</dt>
                                        <dd class="text-base font-bold text-[#1B1B1F]">{{ estadoAhorro.asociado }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5 sm:col-span-4">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">DPI</dt>
                                        <dd class="font-mono text-sm text-[#1B1B1F] tabular-nums">{{ estadoAhorro.dpi || '—' }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5 sm:col-span-12">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Dirección</dt>
                                        <dd class="text-sm text-[#1B1B1F]">{{ estadoAhorro.direccion || '—' }}</dd>
                                    </div>
                                </dl>
                            </article>

                            <!-- Resumen de la cuenta -->
                            <article class="flex h-full flex-col justify-between gap-4 rounded-xl bg-[#071d49] p-6 text-white lg:col-span-5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex flex-col gap-1">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#EEF0FF]">Saldo al Corte</span>
                                        <p class="text-3xl font-bold tracking-tight text-white tabular-nums sm:text-4xl">{{ formatMoney(estadoAhorro.resumen.saldo_actual) }}</p>
                                    </div>
                                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#4c8c2b] text-white" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M21 7H5V5h16v2zm0 2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-3 6.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z"/></svg>
                                    </span>
                                </div>

                                <dl class="grid grid-cols-2 gap-4 border-t border-[#757780] pt-3">
                                    <div class="flex flex-col gap-0.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Cuenta de Ahorro</dt>
                                        <dd class="font-mono text-sm font-semibold text-white tabular-nums">{{ estadoAhorro.cuenta }}</dd>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Fecha de Apertura</dt>
                                        <dd class="font-mono text-sm font-semibold text-white tabular-nums">{{ formatDate(estadoAhorro.fecha_apertura) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>

                        <!-- Detalle de movimientos -->
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                <div class="flex items-center gap-2">
                                    <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-[#4c8c2b]" aria-hidden="true"></span>
                                    <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">Detalle de Movimientos</h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-[#44464F] tabular-nums">
                                    <span>{{ estadoAhorro.resumen.cantidad_movimientos }} registros en el periodo</span>
                                    <span aria-hidden="true">·</span>
                                    <span>Cifras expresadas en Quetzales (Q)</span>
                                </div>
                            </div>

                            <div v-if="estadoAhorro.movimientos.length" class="w-full overflow-x-auto rounded-xl border border-[#C5C6D0] bg-white">
                                <table v-if="estadoAhorro.origen === 'oracle'" class="w-full border-collapse text-left">
                                    <thead class="bg-[#071d49] text-white">
                                        <tr>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Fecha</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Tipo</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Comprobante</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Observaciones</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Monto</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#C5C6D0]">
                                        <tr v-for="(movimiento, index) in estadoAhorro.movimientos" :key="`${movimiento.fecha_movimiento}-${movimiento.comprobante}-${index}`" class="transition-colors odd:bg-white even:bg-[#F5F3F7] hover:bg-[#EEF0FF]">
                                            <td class="px-4 py-2.5 font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatDate(movimiento.fecha_movimiento) }}</td>
                                            <td class="px-4 py-2.5">
                                                <span
                                                    class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-bold"
                                                    :class="String(movimiento.tipo || '').toUpperCase().includes('N/C') ? 'bg-[#EBF5E6] text-[#1D5200]' : String(movimiento.tipo || '').toUpperCase().includes('TRANS') ? 'bg-[#EEF0FF] text-[#071d49]' : 'bg-[#EFEDF1] text-[#1B1B1F]'"
                                                >
                                                    {{ movimiento.tipo || '—' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-[#44464F] tabular-nums">{{ movimiento.comprobante || '—' }}</td>
                                            <td class="min-w-[14rem] max-w-[26rem] whitespace-normal break-words px-4 py-2.5 text-xs text-[#1B1B1F]">{{ movimiento.observaciones || '—' }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatMoney(movimiento.monto) }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-[#071d49] tabular-nums">{{ formatMoney(movimiento.saldo) }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="border-t-2 border-[#071d49] bg-[#EEF0FF]">
                                        <tr>
                                            <td colspan="5" class="px-4 py-3 text-sm font-bold uppercase tracking-wider text-[#071d49]">Saldo al Corte</td>
                                            <td class="px-4 py-3 text-right text-base font-bold text-[#071d49] tabular-nums">{{ formatMoney(estadoAhorro.resumen.saldo_actual) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                                <table v-else class="w-full border-collapse text-left">
                                    <thead class="bg-[#071d49] text-white">
                                        <tr>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Fecha</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Pago</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Comprobante</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Boleta Banco</th>
                                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Referencia</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Monto</th>
                                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#C5C6D0]">
                                        <tr v-for="(movimiento, index) in estadoAhorro.movimientos" :key="`${movimiento.fecha_movimiento}-${movimiento.comprobante}-${index}`" class="transition-colors odd:bg-white even:bg-[#F5F3F7] hover:bg-[#EEF0FF]">
                                            <td class="px-4 py-2.5 font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatDate(movimiento.fecha_movimiento) }}</td>
                                            <td class="px-4 py-2.5">
                                                <span
                                                    class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-bold"
                                                    :class="String(movimiento.pago || '').toUpperCase() === 'NC' ? 'bg-[#EBF5E6] text-[#1D5200]' : String(movimiento.pago || '').toUpperCase() === 'TR' ? 'bg-[#EEF0FF] text-[#071d49]' : 'bg-[#EFEDF1] text-[#1B1B1F]'"
                                                >
                                                    {{ movimiento.pago || '—' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-[#44464F] tabular-nums">{{ movimiento.comprobante || '—' }}</td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-[#44464F]">{{ movimiento.boleta_banco || '—' }}</td>
                                            <td class="min-w-[12rem] max-w-[22rem] whitespace-normal break-words px-4 py-2.5 text-xs text-[#1B1B1F]">{{ movimiento.referencia || '—' }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatMoney(movimiento.monto) }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-[#071d49] tabular-nums">{{ formatMoney(movimiento.saldo) }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="border-t-2 border-[#071d49] bg-[#EEF0FF]">
                                        <tr>
                                            <td colspan="6" class="px-4 py-3 text-sm font-bold uppercase tracking-wider text-[#071d49]">Saldo al Corte</td>
                                            <td class="px-4 py-3 text-right text-base font-bold text-[#071d49] tabular-nums">{{ formatMoney(estadoAhorro.resumen.saldo_actual) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div v-else class="rounded-xl border border-dashed border-[#C5C6D0] bg-[#F5F3F7] px-6 py-12 text-center">
                                <p class="text-lg font-semibold text-[#071d49]">No hay movimientos registrados</p>
                                <p class="mt-1 text-sm text-[#44464F]">La cuenta de ahorro seleccionada no tiene movimientos para mostrar.</p>
                            </div>
                        </div>

                        <!-- Pie de documento -->
                        <footer class="flex flex-col justify-between gap-2 border-t border-[#C5C6D0] pt-4 text-xs text-[#44464F] sm:flex-row sm:items-center">
                            <p>Documento generado electrónicamente · Emitido el {{ estadoAhorro.fecha_emision }}</p>
                            <p>Cooperativa Kato-Ki, R.L. · Uso informativo para el asociado</p>
                        </footer>
                    </div>
                </section>
            </template>
        </main>
    </div>
</template>
