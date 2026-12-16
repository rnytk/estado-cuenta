import { computed, nextTick, ref } from 'vue';

export function useEstadoCuenta(usuario = null) {
    const permissions = new Set(usuario?.permissions || []);
    const canViewCredits = permissions.has('credits.view');
    const canViewSavings = permissions.has('savings.view');
    const defaultApartado = canViewCredits ? 'creditos' : (canViewSavings ? 'ahorros' : 'creditos');

    const criterio = ref('');
    const asociado = ref(null);
    const coincidencias = ref([]);
    const hayMasCoincidencias = ref(false);
    const creditos = ref([]);
    const ahorros = ref([]);
    const errorCreditoOracle = ref('');
    const errorVimacoop = ref('');
    const apartadoActivo = ref(defaultApartado);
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

    async function fetchJson(url, defaultErrorMessage) {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
        });

        if (response.status === 401) {
            window.location.assign('/login');
            return null;
        }

        const data = await response.json().catch(() => ({}));

        if (response.status === 403) {
            throw new Error(data.message || 'No tienes permiso para realizar esta acción.');
        }

        if (!response.ok) {
            throw new Error(data.message || defaultErrorMessage);
        }

        return data;
    }

    async function buscarAsociado() {
        errorBusqueda.value = '';
        coincidencias.value = [];
        hayMasCoincidencias.value = false;

        if (!criterioLimpio.value) {
            errorBusqueda.value = 'Ingresa un código de asociado, DPI o nombre para continuar.';
            return;
        }

        cargandoBusqueda.value = true;
        try {
            const params = new URLSearchParams({ criterio: criterioLimpio.value });
            const data = await fetchJson(`/api/asociados/buscar?${params.toString()}`, 'No fue posible encontrar al asociado.');

            if (!data) {
                return;
            }

            if (!data.asociado && Array.isArray(data.coincidencias)) {
                coincidencias.value = data.coincidencias;
                hayMasCoincidencias.value = Boolean(data.hay_mas_coincidencias);
                return;
            }

            limpiarReportes();
            asociado.value = data.asociado;
            creditos.value = data.creditos || [];
            errorCreditoOracle.value = data.credito_error || '';
            ahorros.value = data.ahorros || [];
            errorVimacoop.value = data.vimacoop_error || '';
            apartadoActivo.value = defaultApartado;
        } catch (exception) {
            limpiarReportes();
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

    function seleccionarAsociado(coincidencia) {
        if (!coincidencia?.codigo_asociado) {
            return;
        }

        criterio.value = coincidencia.codigo_asociado;
        return buscarAsociado();
    }

    function limpiarCoincidencias() {
        coincidencias.value = [];
        hayMasCoincidencias.value = false;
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
            const data = await fetchJson(endpoint, 'No fue posible generar el estado de cuenta del crédito.');

            if (!data) {
                return;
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
            const data = await fetchJson(`${basePath}${queryString ? `?${queryString}` : ''}`, 'No fue posible generar el estado de cuenta del ahorro.');

            if (!data) {
                return;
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
    };
}
