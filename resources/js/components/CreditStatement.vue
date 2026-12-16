<script setup>
import StatementShell from './StatementShell.vue';
import { formatDate, formatMoney } from '../composables/useFormatters';

defineProps({
    statement: { type: Object, required: true },
    canDownload: { type: Boolean, default: true },
});

const emit = defineEmits(['download']);
</script>

<template>
    <StatementShell
        section-id="estado-credito"
        document-label="Estado de Cuenta de Crédito"
        subtitle="KATOKI, R.L."
        :period-text="`Emitido el ${statement.fecha_emision}`"
        section-title="Detalle de Pagos"
        :count-label="`${statement.resumen.cantidad_pagos} pagos registrados`"
        :issued-at="statement.fecha_emision"
        :can-download="canDownload && statement.pagos.length > 0"
        @download="emit('download')"
    >
        <template #cards>
            <article class="flex h-full flex-col justify-between gap-4 rounded-xl border border-[#C5C6D0] bg-[#F5F3F7] p-6 lg:col-span-7">
                <div class="flex items-center justify-between gap-2 border-b border-[#C5C6D0] pb-2.5">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">Datos del Asociado y Crédito</h3>
                    <span class="inline-flex items-center rounded bg-[#EBF5E6] px-2.5 py-0.5 text-[11px] font-bold text-[#1D5200]">
                        Crédito {{ statement.credito }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-12">
                    <div class="flex flex-col gap-0.5 sm:col-span-12">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Nombre Cliente(a)</dt>
                        <dd class="text-base font-bold text-[#1B1B1F]">{{ statement.cliente }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5 sm:col-span-6">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Código del Crédito</dt>
                        <dd class="font-mono text-sm text-[#1B1B1F] tabular-nums">{{ statement.credito }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5 sm:col-span-6">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#44464F]">Fecha de Desembolso</dt>
                        <dd class="font-mono text-sm text-[#1B1B1F] tabular-nums">
                            {{ statement.fecha_desembolso ? formatDate(statement.fecha_desembolso) : 'No disponible' }}
                        </dd>
                    </div>
                </dl>
            </article>

            <article class="flex h-full flex-col justify-between gap-4 rounded-xl bg-[#071d49] p-6 text-white lg:col-span-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#EEF0FF]">Total Pagado</span>
                        <p class="text-3xl font-bold tracking-tight text-white tabular-nums sm:text-4xl">{{ formatMoney(statement.resumen.total_pagado) }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#4c8c2b] text-white" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M21 7H5V5h16v2zm0 2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-3 6.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z" /></svg>
                    </span>
                </div>

                <dl class="grid grid-cols-3 gap-3 border-t border-[#757780] pt-3">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Capital</dt>
                        <dd class="font-mono text-xs font-semibold text-white tabular-nums">{{ formatMoney(statement.resumen.capital) }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Interés</dt>
                        <dd class="font-mono text-xs font-semibold text-white tabular-nums">{{ formatMoney(statement.resumen.interes) }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-[#EEF0FF]">Mora</dt>
                        <dd class="font-mono text-xs font-semibold text-white tabular-nums">{{ formatMoney(statement.resumen.mora) }}</dd>
                    </div>
                </dl>
            </article>
        </template>

        <template #table>
            <div v-if="statement.pagos.length" class="w-full overflow-x-auto rounded-xl border border-[#C5C6D0] bg-white">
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
                        <tr v-for="(pago, index) in statement.pagos" :key="`${pago.pago_numero}-${pago.fecha_pago}-${index}`" class="transition-colors odd:bg-white even:bg-[#F5F3F7] hover:bg-[#EEF0FF]">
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
                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-[#071d49] tabular-nums">{{ formatMoney(statement.resumen.capital) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-[#071d49] tabular-nums">{{ formatMoney(statement.resumen.interes) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-[#071d49] tabular-nums">{{ formatMoney(statement.resumen.mora) }}</td>
                            <td class="px-4 py-3 text-right text-base font-bold text-[#071d49] tabular-nums">{{ formatMoney(statement.resumen.total_pagado) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div v-else class="rounded-xl border border-dashed border-[#C5C6D0] bg-[#F5F3F7] px-6 py-12 text-center">
                <p class="text-lg font-semibold text-[#071d49]">No hay pagos registrados</p>
                <p class="mt-1 text-sm text-[#44464F]">El crédito seleccionado no tiene movimientos que cumplan los criterios del reporte.</p>
            </div>
        </template>
    </StatementShell>
</template>
