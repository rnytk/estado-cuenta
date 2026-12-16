<script setup>
import { computed, ref } from 'vue';
import AdminPanel from './AdminPanel.vue';
import AssociateHeaderCard from './AssociateHeaderCard.vue';
import AssociateMatchesList from './AssociateMatchesList.vue';
import AssociateSearchHero from './AssociateSearchHero.vue';
import CreditStatement from './CreditStatement.vue';
import DateRangeFilter from './DateRangeFilter.vue';
import ProductTabs from './ProductTabs.vue';
import SavingsStatement from './SavingsStatement.vue';
import { useEstadoCuenta } from '../composables/useEstadoCuenta';

const props = defineProps({
    usuario: { type: Object, default: null },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const permissions = computed(() => new Set(props.usuario?.permissions || []));
const hasPermission = (permission) => permissions.value.has(permission);

const canSearchAssociates = computed(() => hasPermission('associates.search'));
const canViewCredits = computed(() => hasPermission('credits.view'));
const canDownloadCreditPdf = computed(() => hasPermission('credits.download_pdf'));
const canViewSavings = computed(() => hasPermission('savings.view'));
const canDownloadSavingsPdf = computed(() => hasPermission('savings.download_pdf'));
const canReprintReceipt = computed(() => hasPermission('savings.reprint_receipt'));
const canManageUsers = computed(() => hasPermission('users.manage'));
const canManageRoles = computed(() => hasPermission('roles.manage'));
const canViewAudit = computed(() => hasPermission('audit.view'));
const canAccessAdmin = computed(() => canManageUsers.value || canManageRoles.value || canViewAudit.value);

const vistaActiva = ref(canSearchAssociates.value ? 'consultas' : (canAccessAdmin.value ? 'admin' : 'consultas'));

const {
    criterio,
    asociado,
    coincidencias,
    hayMasCoincidencias,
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
    seleccionarAsociado,
    limpiarCoincidencias,
    seleccionarCredito,
    seleccionarAhorro,
    generarEstadoAhorro,
    descargarAhorro,
    descargarCredito,
} = useEstadoCuenta(props.usuario);
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-katoki-blue">
        <header class="border-b border-katoki-forest/20 bg-katoki-blue text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-5">
                <a href="/" class="flex items-center gap-3" aria-label="Inicio de créditos">
                    <img :src="'/images/logo-katoki-simbolo.png'" alt="Cooperativa Kato-Ki, R.L." class="h-11 w-auto" />
                    <span><b class="block tracking-tight">CRÉDITOS Y AHORROS</b><small class="text-white/70">Portal de consulta historica</small></span>
                </a>

                <div class="flex flex-wrap items-center gap-3">
                    <nav v-if="canAccessAdmin && canSearchAssociates" class="flex items-center gap-1.5 rounded-full bg-white/10 p-1" aria-label="Navegación principal">
                        <button
                            type="button"
                            class="rounded-full px-3.5 py-1 text-xs font-semibold transition"
                            :class="vistaActiva === 'consultas' ? 'bg-katoki-green text-white' : 'text-white/80 hover:text-white'"
                            @click="vistaActiva = 'consultas'"
                        >
                            Consultas
                        </button>
                        <button
                            type="button"
                            class="rounded-full px-3.5 py-1 text-xs font-semibold transition"
                            :class="vistaActiva === 'admin' ? 'bg-katoki-green text-white' : 'text-white/80 hover:text-white'"
                            @click="vistaActiva = 'admin'"
                        >
                            Administración
                        </button>
                    </nav>

                    <div v-if="usuario?.name || usuario?.email" class="hidden text-right sm:block">
                        <p class="text-sm font-semibold leading-tight text-white">
                            {{ usuario.name }}
                            <span v-if="usuario.roles?.length" class="ml-1.5 rounded bg-white/15 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide">
                                {{ usuario.roles[0] }}
                            </span>
                        </p>
                        <p v-if="usuario.email" class="text-xs text-white/70">{{ usuario.email }}</p>
                    </div>

                    <form v-if="usuario" method="POST" action="/logout">
                        <input type="hidden" name="_token" :value="csrfToken" />
                        <button
                            type="submit"
                            class="rounded-full border border-katoki-lime/60 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-white/10 focus:outline-none focus:ring-4 focus:ring-katoki-lime/40"
                        >
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-6 py-10 sm:py-14">
            <AdminPanel
                v-if="vistaActiva === 'admin' && canAccessAdmin"
                :can-manage-users="canManageUsers"
                :can-manage-roles="canManageRoles"
                :can-view-audit="canViewAudit"
            />

            <div
                v-else-if="!canSearchAssociates"
                class="rounded-3xl bg-white p-8 text-center shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20"
            >
                <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">ACCESO LIMITADO</p>
                <h1 class="mt-2 text-2xl font-semibold text-katoki-blue">Sin módulos de consulta asignados</h1>
                <p class="mt-2 text-sm text-katoki-gray">
                    Tu cuenta está activa, pero actualmente no tiene permisos asignados para consultar asociados. Contacta al administrador.
                </p>
            </div>

            <template v-else-if="!asociado">
                <AssociateSearchHero
                    v-model:criterio="criterio"
                    :loading="cargandoBusqueda"
                    :error="errorBusqueda"
                    @submit="buscarAsociado"
                />

                <AssociateMatchesList
                    v-if="coincidencias.length"
                    :coincidencias="coincidencias"
                    :hay-mas="hayMasCoincidencias"
                    :loading="cargandoBusqueda"
                    @select="seleccionarAsociado"
                />
            </template>

            <template v-else>
                <AssociateHeaderCard
                    v-model:criterio="criterio"
                    :asociado="asociado"
                    :loading="cargandoBusqueda"
                    :error="errorBusqueda"
                    @submit="buscarAsociado"
                />

                <AssociateMatchesList
                    v-if="coincidencias.length"
                    :coincidencias="coincidencias"
                    :hay-mas="hayMasCoincidencias"
                    :loading="cargandoBusqueda"
                    :can-cancel="true"
                    @select="seleccionarAsociado"
                    @cancel="limpiarCoincidencias"
                />

                <template v-else>
                    <ProductTabs
                        v-model:apartado-activo="apartadoActivo"
                        :creditos="creditos"
                        :ahorros="ahorros"
                        :cargando-credito="cargandoCredito"
                        :cargando-ahorro="cargandoAhorro"
                        :error-credito="errorCredito"
                        :error-credito-oracle="errorCreditoOracle"
                        :error-vimacoop="errorVimacoop"
                        :can-view-credits="canViewCredits"
                        :can-view-savings="canViewSavings"
                        @select-credit="seleccionarCredito"
                        @select-savings="seleccionarAhorro"
                    />

                    <CreditStatement
                        v-if="apartadoActivo === 'creditos' && canViewCredits && estadoCredito"
                        :statement="estadoCredito"
                        :can-download="canDownloadCreditPdf"
                        @download="descargarCredito"
                    />

                    <DateRangeFilter
                        v-if="apartadoActivo === 'ahorros' && canViewSavings && cuentaAhorroSeleccionada"
                        v-model:desde="fechaDesde"
                        v-model:hasta="fechaHasta"
                        :cuenta="cuentaAhorroSeleccionada"
                        :loading="cargandoAhorro"
                        :error="errorAhorro"
                        @submit="generarEstadoAhorro"
                    />

                    <SavingsStatement
                        v-if="apartadoActivo === 'ahorros' && canViewSavings && estadoAhorro"
                        :statement="estadoAhorro"
                        :can-download="canDownloadSavingsPdf"
                        :can-reprint="canReprintReceipt"
                        @download="descargarAhorro"
                    />
                </template>
            </template>
        </main>
    </div>
</template>
