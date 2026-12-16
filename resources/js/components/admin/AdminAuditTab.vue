<script setup>
import { onMounted, ref } from 'vue';
import { adminRequest } from '../../composables/useAdminApi';

const ACTION_LABELS = {
    'auth.login': { label: 'Inicio de sesión', badge: 'bg-emerald-50 text-emerald-700' },
    'auth.login_pending': { label: 'Ingreso pendiente', badge: 'bg-amber-50 text-amber-700' },
    'auth.login_blocked': { label: 'Ingreso bloqueado', badge: 'bg-rose-50 text-rose-700' },
    'auth.logout': { label: 'Cierre de sesión', badge: 'bg-stone-100 text-stone-700' },
    'auth.session_revoked': { label: 'Sesión revocada', badge: 'bg-rose-50 text-rose-700' },
    'associates.search': { label: 'Búsqueda de asociado', badge: 'bg-sky-50 text-sky-700' },
    'credits.list_view': { label: 'Listado créditos', badge: 'bg-indigo-50 text-indigo-700' },
    'credits.statement_view': { label: 'Consulta crédito', badge: 'bg-indigo-50 text-indigo-700' },
    'credits.statement_download': { label: 'PDF crédito', badge: 'bg-blue-50 text-blue-700' },
    'savings.list_view': { label: 'Listado ahorros', badge: 'bg-teal-50 text-teal-700' },
    'savings.statement_view': { label: 'Consulta ahorro', badge: 'bg-teal-50 text-teal-700' },
    'savings.statement_download': { label: 'PDF ahorro', badge: 'bg-cyan-50 text-cyan-700' },
    'savings.receipt_reprint': { label: 'Reimpresión comprobante', badge: 'bg-purple-50 text-purple-700' },
    'admin.user_created': { label: 'Usuario creado', badge: 'bg-amber-50 text-amber-800' },
    'admin.user_updated': { label: 'Usuario editado', badge: 'bg-amber-50 text-amber-800' },
    'admin.role_created': { label: 'Rol creado', badge: 'bg-amber-50 text-amber-800' },
    'admin.role_updated': { label: 'Rol editado', badge: 'bg-amber-50 text-amber-800' },
};

const logs = ref([]);
const users = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);
const error = ref('');

const filters = ref({
    user_id: '',
    action: '',
    desde: '',
    hasta: '',
    search: '',
});

function actionMeta(action) {
    return ACTION_LABELS[action] || { label: action, badge: 'bg-stone-100 text-stone-700' };
}

async function loadLogs(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const params = new URLSearchParams({ page: String(page) });

        if (filters.value.user_id) {
            params.set('user_id', filters.value.user_id);
        }

        if (filters.value.action) {
            params.set('action', filters.value.action);
        }

        if (filters.value.desde) {
            params.set('desde', filters.value.desde);
        }

        if (filters.value.hasta) {
            params.set('hasta', filters.value.hasta);
        }

        if (filters.value.search.trim()) {
            params.set('search', filters.value.search.trim());
        }

        const data = await adminRequest(`/api/admin/audit-logs?${params.toString()}`);

        if (!data) {
            return;
        }

        logs.value = data.logs?.data || [];
        pagination.value = {
            current_page: data.logs?.current_page || 1,
            last_page: data.logs?.last_page || 1,
            total: data.logs?.total || 0,
        };
        users.value = data.users || [];
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}

onMounted(() => loadLogs(1));
</script>

<template>
    <div class="flex flex-col gap-6">
        <div>
            <h2 class="text-xl font-semibold text-katoki-blue">Bitácora de Auditoría</h2>
            <p class="mt-1 text-sm text-katoki-gray">
                Historial de ingresos con Microsoft 365, búsquedas de asociados, consultas, descargas PDF, reimpresiones y cambios administrativos.
            </p>
        </div>

        <form class="grid gap-3 rounded-2xl border border-katoki-green/20 bg-stone-50 p-4 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="loadLogs(1)">
            <select
                v-model="filters.user_id"
                class="rounded-xl border border-katoki-gray/35 bg-white px-3 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                @change="loadLogs(1)"
            >
                <option value="">Todos los usuarios</option>
                <option v-for="user in users" :key="user.id" :value="String(user.id)">
                    {{ user.name }} ({{ user.email }})
                </option>
            </select>

            <select
                v-model="filters.action"
                class="rounded-xl border border-katoki-gray/35 bg-white px-3 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                @change="loadLogs(1)"
            >
                <option value="">Todas las acciones</option>
                <option value="auth.">Todos los accesos (Login/Logout)</option>
                <option value="associates.search">Búsqueda de asociados</option>
                <option value="credits.statement_view">Consulta estado crédito</option>
                <option value="credits.statement_download">Descarga PDF crédito</option>
                <option value="savings.statement_view">Consulta estado ahorro</option>
                <option value="savings.statement_download">Descarga PDF ahorro</option>
                <option value="savings.receipt_reprint">Reimpresión comprobante</option>
                <option value="admin.">Cambios administrativos</option>
            </select>

            <input
                v-model="filters.desde"
                type="date"
                aria-label="Fecha desde"
                class="rounded-xl border border-katoki-gray/35 bg-white px-3 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
            />

            <input
                v-model="filters.hasta"
                type="date"
                aria-label="Fecha hasta"
                class="rounded-xl border border-katoki-gray/35 bg-white px-3 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
            />

            <input
                v-model="filters.search"
                type="text"
                placeholder="Asociado, cuenta, detalle..."
                class="rounded-xl border border-katoki-gray/35 bg-white px-3 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
            />

            <button
                type="submit"
                class="rounded-xl bg-katoki-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-katoki-blue/90"
            >
                Buscar
            </button>
        </form>

        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ error }}
        </p>

        <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="bg-[#071d49] text-white">
                    <tr>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Fecha / Hora</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Usuario</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Acción</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Objetivo</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Detalle</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    <tr v-if="loading">
                        <td colspan="6" class="px-4 py-8 text-center text-katoki-gray">Cargando bitácora…</td>
                    </tr>
                    <tr v-else-if="!logs.length">
                        <td colspan="6" class="px-4 py-8 text-center text-katoki-gray">No hay registros para los filtros seleccionados.</td>
                    </tr>
                    <tr v-for="log in logs" v-else :key="log.id" class="hover:bg-stone-50">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-katoki-gray">
                            {{ log.created_at }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-katoki-blue">{{ log.user_name || 'Sistema / Invitado' }}</p>
                            <p class="text-xs text-katoki-gray">{{ log.user_email || '—' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="actionMeta(log.action).badge">
                                {{ actionMeta(log.action).label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-katoki-blue">
                            {{ log.target_id || '—' }}
                        </td>
                        <td class="max-w-md px-4 py-3 text-xs text-katoki-blue">
                            {{ log.description || '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-katoki-gray">
                            {{ log.ip_address || '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 text-sm text-katoki-gray sm:flex-row">
            <p>Total: {{ pagination.total }} registro(s)</p>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-katoki-blue transition hover:bg-stone-100 disabled:opacity-40"
                    :disabled="pagination.current_page <= 1 || loading"
                    @click="loadLogs(pagination.current_page - 1)"
                >
                    Anterior
                </button>
                <span class="px-2 text-xs">Página {{ pagination.current_page }} de {{ pagination.last_page }}</span>
                <button
                    type="button"
                    class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-katoki-blue transition hover:bg-stone-100 disabled:opacity-40"
                    :disabled="pagination.current_page >= pagination.last_page || loading"
                    @click="loadLogs(pagination.current_page + 1)"
                >
                    Siguiente
                </button>
            </div>
        </div>
    </div>
</template>
