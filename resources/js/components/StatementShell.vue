<script setup>
defineProps({
    sectionId: { type: String, required: true },
    documentLabel: { type: String, required: true },
    subtitle: { type: String, default: 'KATOKI, R.L.' },
    periodText: { type: String, required: true },
    sectionTitle: { type: String, required: true },
    countLabel: { type: String, required: true },
    issuedAt: { type: String, required: true },
    canDownload: { type: Boolean, default: false },
});

const emit = defineEmits(['download']);
</script>

<template>
    <section :id="sectionId" class="mt-12 scroll-mt-6 overflow-hidden rounded-xl border border-[#C5C6D0] bg-white shadow-sm" aria-live="polite">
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
                            {{ documentLabel }}
                        </span>
                        <button
                            v-if="canDownload"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#4c8c2b] bg-white px-3 py-1.5 text-xs font-bold text-[#1D5200] transition hover:bg-[#EBF5E6] focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                            type="button"
                            @click="emit('download')"
                        >
                            <span aria-hidden="true">↓</span> Descargar PDF
                        </button>
                    </div>
                    <p class="text-lg font-semibold text-[#1B1B1F]">{{ subtitle }}</p>
                    <p class="text-xs text-[#44464F] tabular-nums">{{ periodText }}</p>
                </div>
            </header>

            <!-- Bloque de tarjetas -->
            <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-12">
                <slot name="cards" />
            </div>

            <!-- Detalle de movimientos/pagos -->
            <div class="flex flex-col gap-3">
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-2">
                        <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full bg-[#4c8c2b]" aria-hidden="true"></span>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-[#071d49]">{{ sectionTitle }}</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#44464F] tabular-nums">
                        <span>{{ countLabel }}</span>
                        <span aria-hidden="true">·</span>
                        <span>Cifras expresadas en Quetzales (Q)</span>
                    </div>
                </div>

                <slot name="table" />
            </div>

            <!-- Pie de documento -->
            <footer class="flex flex-col justify-between gap-2 border-t border-[#C5C6D0] pt-4 text-xs text-[#44464F] sm:flex-row sm:items-center">
                <p>Documento generado electrónicamente · Emitido el {{ issuedAt }}</p>
                <p>Cooperativa Kato-Ki, R.L. · Uso informativo para el asociado</p>
            </footer>
        </div>
    </section>
</template>
