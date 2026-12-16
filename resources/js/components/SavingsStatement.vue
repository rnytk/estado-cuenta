<script setup>
import { computed } from 'vue';
import StatementShell from './StatementShell.vue';
import { formatDate, formatMoney } from '../composables/useFormatters';

const props = defineProps({
    statement: { type: Object, required: true },
    canDownload: { type: Boolean, default: true },
    canReprint: { type: Boolean, default: true },
});

const emit = defineEmits(['download']);

const periodText = computed(() => (
    props.statement.fecha_desde && props.statement.fecha_hasta
        ? `Periodo: ${formatDate(props.statement.fecha_desde)} al ${formatDate(props.statement.fecha_hasta)}`
        : 'Periodo: Todos los movimientos'
));

const isClosed = computed(() => String(props.statement.estado_ahorro || 'A').toUpperCase() === 'C');

function movementBadgeClass(label, isOracle) {
    const normalized = String(label || '').toUpperCase();

    if (isOracle ? normalized.includes('N/C') : normalized === 'NC') {
        return 'bg-[#EBF5E6] text-[#1D5200]';
    }

    if (isOracle ? normalized.includes('TRANS') : normalized === 'TR') {
        return 'bg-[#EEF0FF] text-[#071d49]';
    }

    return 'bg-[#EFEDF1] text-[#1B1B1F]';
}
</script>

<template>
    <StatementShell
        section-id="estado-ahorro"
        document-label="Estado de Cuenta de Ahorro"
        :subtitle="statement.descripcion || 'KATOKI, R.L.'"
        :period-text="periodText"
        section-title="Detalle de Movimientos"
        :count-label="`${statement.resumen.cantidad_movimientos} registros en el periodo`"
        :issued-at="statement.fecha_emision"
        :can-download="canDownload && statement.movimientos.length > 0"
        @download="emit('download')"
    >
        <template #cards>
            <article class="flex h-full flex-col justify-between gap-4 rounded-xl border border-[#C5C6D0] bg-[#F5F3F7] p-6 lg:col-span-7">
                <div class="flex items-center justify-between gap-2 border-b border-[#C5C6D0] pb-2.5">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">Datos del Asociado</h3>
                    <span
                        role="status"
                        class="inline-flex items-center gap-1 rounded px-2.5 py-0.5 text-[11px] font-bold"
                        :class="isClosed ? 'bg-[#FFDAD6] text-[#93000A]' : 'bg-[#EBF5E6] text-[#1D5200]'"
                    >
                        {{ isClosed ? 'Cuenta Cancelada' : 'Cuenta Activa' }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-12">
                    <div class="flex flex-col gap-0.5 sm:col-span-8">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Nombre Cliente(a)</dt>
                        <dd class="text-base font-bold text-[#1B1B1F]">{{ statement.asociado }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5 sm:col-span-4">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">DPI</dt>
                        <dd class="font-mono text-sm text-[#1B1B1F] tabular-nums">{{ statement.dpi || '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5 sm:col-span-12">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Dirección</dt>
                        <dd class="text-sm text-[#1B1B1F]">{{ statement.direccion || '—' }}</dd>
                    </div>
                </dl>
            </article>

            <article class="flex h-full flex-col justify-between gap-4 rounded-xl bg-[#071d49] p-6 text-white lg:col-span-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#EEF0FF]">Saldo al Corte</span>
                        <p class="text-3xl font-bold tracking-tight text-white tabular-nums sm:text-4xl">{{ formatMoney(statement.resumen.saldo_actual) }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#4c8c2b] text-white" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M21 7H5V5h16v2zm0 2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-3 6.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z" /></svg>
                    </span>
                </div>

                <dl class="grid grid-cols-2 gap-4 border-t border-[#757780] pt-3">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Cuenta de Ahorro</dt>
                        <dd class="font-mono text-sm font-semibold text-white tabular-nums">{{ statement.cuenta }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Fecha de Apertura</dt>
                        <dd class="font-mono text-sm font-semibold text-white tabular-nums">{{ formatDate(statement.fecha_apertura) }}</dd>
                    </div>
                </dl>
            </article>
        </template>

        <template #table>
            <div v-if="statement.movimientos.length" class="w-full overflow-x-auto rounded-xl border border-[#C5C6D0] bg-white">
                <table v-if="statement.origen === 'oracle'" class="w-full border-collapse text-left">
                    <thead class="bg-[#071d49] text-white">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Fecha</th>
                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Tipo</th>
                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Comprobante</th>
                            <th scope="col" class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Observaciones</th>
                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Monto</th>
                            <th scope="col" class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider">Saldo</th>
                            <th v-if="canReprint" scope="col" class="px-4 py-2.5 text-center text-[11px] font-bold uppercase tracking-wider">Reimprimir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C5C6D0]">
                        <tr v-for="(movimiento, index) in statement.movimientos" :key="`${movimiento.codigo_movimiento || index}-${movimiento.fecha_movimiento}-${movimiento.comprobante}`" class="transition-colors odd:bg-white even:bg-[#F5F3F7] hover:bg-[#EEF0FF]">
                            <td class="px-4 py-2.5 font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatDate(movimiento.fecha_movimiento) }}</td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-bold" :class="movementBadgeClass(movimiento.tipo, true)">
                                    {{ movimiento.tipo || '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-[#44464F] tabular-nums">{{ movimiento.comprobante || '—' }}</td>
                            <td class="min-w-[14rem] max-w-[26rem] whitespace-normal break-words px-4 py-2.5 text-xs text-[#1B1B1F]">{{ movimiento.observaciones || '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatMoney(movimiento.monto) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-[#071d49] tabular-nums">{{ formatMoney(movimiento.saldo) }}</td>
                            <td v-if="canReprint" class="px-4 py-2.5 text-center">
                                <a
                                    v-if="movimiento.codigo_movimiento && movimiento.comprobante && Number(movimiento.tipo_correlacional) !== 2"
                                    :href="`/vimacoop/comprobantes/${encodeURIComponent(movimiento.codigo_movimiento)}/pdf`"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#4c8c2b] bg-white px-2.5 py-1 text-[11px] font-bold text-[#1D5200] transition hover:bg-[#EBF5E6] focus:outline-none focus:ring-2 focus:ring-katoki-lime/40"
                                >
                                    Reimprimir
                                </a>
                                <span v-else class="text-xs text-[#757780]">—</span>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t-2 border-[#071d49] bg-[#EEF0FF]">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-sm font-bold uppercase tracking-wider text-[#071d49]">Saldo al Corte</td>
                            <td class="px-4 py-3 text-right text-base font-bold text-[#071d49] tabular-nums">{{ formatMoney(statement.resumen.saldo_actual) }}</td>
                            <td v-if="canReprint"></td>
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
                        <tr v-for="(movimiento, index) in statement.movimientos" :key="`${movimiento.fecha_movimiento}-${movimiento.comprobante}-${index}`" class="transition-colors odd:bg-white even:bg-[#F5F3F7] hover:bg-[#EEF0FF]">
                            <td class="px-4 py-2.5 font-mono text-xs text-[#1B1B1F] tabular-nums">{{ formatDate(movimiento.fecha_movimiento) }}</td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-bold" :class="movementBadgeClass(movimiento.pago, false)">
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
                            <td class="px-4 py-3 text-right text-base font-bold text-[#071d49] tabular-nums">{{ formatMoney(statement.resumen.saldo_actual) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div v-else class="rounded-xl border border-dashed border-[#C5C6D0] bg-[#F5F3F7] px-6 py-12 text-center">
                <p class="text-lg font-semibold text-[#071d49]">No hay movimientos registrados</p>
                <p class="mt-1 text-sm text-[#44464F]">La cuenta de ahorro seleccionada no tiene movimientos para mostrar.</p>
            </div>
        </template>
    </StatementShell>
</template>
