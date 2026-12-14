import { computed, nextTick, ref } from 'vue';

export function useEstadoCuenta() {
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

    const criterioLimpio = computed(() => criterio.value.trim());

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
        if (!estadoCredito.value) {
            return;
        }

        const pdfPath = (estadoCredito.value.origen || origenCreditoSeleccionado.value) === 'oracle'
            ? `/vimacoop/creditos/${encodeURIComponent(estadoCredito.value.credito)}/estado-cuenta.pdf`
            : `/creditos/${encodeURIComponent(estadoCredito.value.credito)}/estado-cuenta.pdf`;
        window.location.assign(pdfPath);
    }

    return {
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
    };
}
