<script setup>
import { computed, onMounted, ref } from 'vue';
import { adminRequest, groupPermissionsByModule } from '../../composables/useAdminApi';

const users = ref([]);
const roles = ref([]);
const permissionCatalog = ref([]);
const loading = ref(false);
const saving = ref(false);
const error = ref('');
const formError = ref('');
const successMessage = ref('');

const search = ref('');
const statusFilter = ref('');
const roleFilter = ref('');

const editorOpen = ref(false);
const isCreating = ref(false);
const form = ref({
    id: null,
    name: '',
    email: '',
    is_active: true,
    role: '',
    permissions: [],
});

const permissionGroups = computed(() => groupPermissionsByModule(permissionCatalog.value));

const selectedRolePermissions = computed(() => {
    const roleObj = roles.value.find((item) => item.name === form.value.role);

    return new Set(roleObj?.permissions || []);
});

async function loadUsers() {
    loading.value = true;
    error.value = '';

    try {
        const params = new URLSearchParams();

        if (search.value.trim()) {
            params.set('search', search.value.trim());
        }

        if (statusFilter.value) {
            params.set('status', statusFilter.value);
        }

        if (roleFilter.value) {
            params.set('role', roleFilter.value);
        }

        const qs = params.toString();
        const data = await adminRequest(`/api/admin/users${qs ? `?${qs}` : ''}`);

        if (!data) {
            return;
        }

        users.value = data.users || [];
        roles.value = data.roles || [];
        permissionCatalog.value = data.permission_catalog || [];
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}

function openCreateForm() {
    isCreating.value = true;
    formError.value = '';
    successMessage.value = '';
    form.value = {
        id: null,
        name: '',
        email: '',
        is_active: true,
        role: 'receptoria',
        permissions: [],
    };
    editorOpen.value = true;
}

function openEditForm(user) {
    isCreating.value = false;
    formError.value = '';
    successMessage.value = '';
    form.value = {
        id: user.id,
        name: user.name,
        email: user.email,
        is_active: Boolean(user.is_active),
        role: user.role || '',
        permissions: [...(user.direct_permissions || [])],
    };
    editorOpen.value = true;
}

function closeEditor() {
    editorOpen.value = false;
    formError.value = '';
}

function isCheckedPermission(name) {
    return selectedRolePermissions.value.has(name) || form.value.permissions.includes(name);
}

function toggleDirectPermission(name) {
    if (selectedRolePermissions.value.has(name)) {
        return;
    }

    if (form.value.permissions.includes(name)) {
        form.value.permissions = form.value.permissions.filter((item) => item !== name);
    } else {
        form.value.permissions = [...form.value.permissions, name];
    }
}

async function saveUser() {
    formError.value = '';
    successMessage.value = '';
    saving.value = true;

    try {
        const directOnly = form.value.permissions.filter(
            (permission) => !selectedRolePermissions.value.has(permission),
        );

        const payload = {
            name: form.value.name,
            is_active: form.value.is_active,
            role: form.value.role || null,
            permissions: directOnly,
        };

        if (isCreating.value) {
            payload.email = form.value.email;
            await adminRequest('/api/admin/users', { method: 'POST', body: payload });
            successMessage.value = 'Usuario pre-autorizado correctamente.';
        } else {
            await adminRequest(`/api/admin/users/${form.value.id}`, { method: 'PATCH', body: payload });
            successMessage.value = 'Usuario actualizado correctamente.';
        }

        editorOpen.value = false;
        await loadUsers();
    } catch (exception) {
        formError.value = exception.message;
    } finally {
        saving.value = false;
    }
}

onMounted(loadUsers);
</script>

<template>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-semibold text-katoki-blue">Gestión de Usuarios</h2>
                <p class="mt-1 text-sm text-katoki-gray">
                    Pre-autoriza correos de Microsoft 365, activa o desactiva accesos y asigna roles o permisos individuales.
                </p>
            </div>
            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl bg-katoki-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40"
                @click="openCreateForm"
            >
                + Pre-autorizar usuario
            </button>
        </div>

        <form class="grid gap-3 rounded-2xl border border-katoki-green/20 bg-stone-50 p-4 sm:grid-cols-4" @submit.prevent="loadUsers">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar por nombre o correo..."
                class="rounded-xl border border-katoki-gray/35 bg-white px-3.5 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30 sm:col-span-2"
            />
            <select
                v-model="statusFilter"
                class="rounded-xl border border-katoki-gray/35 bg-white px-3.5 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                @change="loadUsers"
            >
                <option value="">Todos los estados</option>
                <option value="active">Activos</option>
                <option value="inactive">Pendientes / Desactivados</option>
            </select>
            <div class="flex gap-2">
                <select
                    v-model="roleFilter"
                    class="min-w-0 flex-1 rounded-xl border border-katoki-gray/35 bg-white px-3.5 py-2 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                    @change="loadUsers"
                >
                    <option value="">Todos los roles</option>
                    <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
                </select>
                <button
                    type="submit"
                    class="rounded-xl bg-katoki-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-katoki-blue/90"
                >
                    Filtrar
                </button>
            </div>
        </form>

        <p v-if="successMessage" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ successMessage }}
        </p>
        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ error }}
        </p>

        <!-- Editor inline -->
        <section v-if="editorOpen" class="rounded-2xl border border-katoki-green/30 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-stone-200 pb-4">
                <h3 class="text-lg font-semibold text-katoki-blue">
                    {{ isCreating ? 'Pre-autorizar nuevo usuario' : `Editar usuario: ${form.email}` }}
                </h3>
                <button type="button" class="text-sm font-medium text-katoki-gray hover:text-katoki-blue" @click="closeEditor">
                    Cancelar
                </button>
            </div>

            <form class="mt-5 flex flex-col gap-5" @submit.prevent="saveUser">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-katoki-gray">Nombre completo</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="w-full rounded-xl border border-katoki-gray/35 px-3.5 py-2.5 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                            placeholder="Ej. María Pérez"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-katoki-gray">Correo Microsoft 365</label>
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            :disabled="!isCreating"
                            class="w-full rounded-xl border border-katoki-gray/35 px-3.5 py-2.5 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30 disabled:bg-stone-100 disabled:text-katoki-gray"
                            placeholder="usuario@katoki.coop"
                        />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 sm:items-end">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-katoki-gray">Rol base</label>
                        <select
                            v-model="form.role"
                            class="w-full rounded-xl border border-katoki-gray/35 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                        >
                            <option value="">Sin rol base (solo permisos directos)</option>
                            <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
                        </select>
                    </div>
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-katoki-green/25 bg-stone-50 px-4 py-2.5">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-katoki-green" />
                        <span class="text-sm font-medium text-katoki-blue">Usuario activo (autorizado para ingresar)</span>
                    </label>
                </div>

                <div>
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-katoki-gray">
                        Permisos por módulo (los marcados "Por rol" se heredan del rol seleccionado; puedes activar permisos adicionales)
                    </p>
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <div v-for="group in permissionGroups" :key="group.module" class="rounded-xl border border-stone-200 bg-stone-50 p-3.5">
                            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-katoki-green">{{ group.module }}</p>
                            <div class="flex flex-col gap-2">
                                <label
                                    v-for="perm in group.items"
                                    :key="perm.name"
                                    class="flex items-start gap-2.5 text-sm"
                                    :class="selectedRolePermissions.has(perm.name) ? 'cursor-default opacity-80' : 'cursor-pointer'"
                                >
                                    <input
                                        type="checkbox"
                                        class="mt-0.5 h-4 w-4 accent-katoki-green"
                                        :checked="isCheckedPermission(perm.name)"
                                        :disabled="selectedRolePermissions.has(perm.name)"
                                        @change="toggleDirectPermission(perm.name)"
                                    />
                                    <span class="flex flex-col">
                                        <span class="font-medium text-katoki-blue">
                                            {{ perm.label }}
                                            <span
                                                v-if="selectedRolePermissions.has(perm.name)"
                                                class="ml-1 rounded bg-katoki-blue/10 px-1.5 py-0.5 text-[10px] font-semibold text-katoki-blue"
                                            >
                                                Por rol
                                            </span>
                                        </span>
                                        <span class="text-xs text-katoki-gray">{{ perm.description }}</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <p v-if="formError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700" role="alert">
                    {{ formError }}
                </p>

                <div class="flex justify-end gap-3">
                    <button
                        type="button"
                        class="rounded-xl border border-katoki-gray/30 px-4 py-2 text-sm font-medium text-katoki-gray hover:bg-stone-100"
                        @click="closeEditor"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="rounded-xl bg-katoki-green px-5 py-2 text-sm font-semibold text-white transition hover:bg-katoki-forest disabled:opacity-60"
                    >
                        {{ saving ? 'Guardando…' : (isCreating ? 'Crear usuario' : 'Guardar cambios') }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Tabla de usuarios -->
        <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="bg-[#071d49] text-white">
                    <tr>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Usuario</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Estado</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Rol / Permisos</th>
                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider">Último acceso</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    <tr v-if="loading">
                        <td colspan="5" class="px-4 py-8 text-center text-katoki-gray">Cargando usuarios…</td>
                    </tr>
                    <tr v-else-if="!users.length">
                        <td colspan="5" class="px-4 py-8 text-center text-katoki-gray">No se encontraron usuarios con esos filtros.</td>
                    </tr>
                    <tr v-for="user in users" v-else :key="user.id" class="hover:bg-stone-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-katoki-blue">{{ user.name }}</p>
                            <p class="text-xs text-katoki-gray">{{ user.email }}</p>
                            <span
                                class="mt-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                :class="user.has_microsoft_linked ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700'"
                            >
                                {{ user.has_microsoft_linked ? 'M365 vinculado' : 'Pendiente primer ingreso' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="user.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="user.is_active ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                {{ user.is_active ? 'Activo' : 'Inactivo / Pendiente' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded bg-[#EEF0FF] px-2 py-0.5 text-xs font-semibold text-[#071d49]">
                                    {{ user.role || 'Sin rol' }}
                                </span>
                                <span
                                    v-if="user.direct_permissions?.length"
                                    class="rounded bg-[#EBF5E6] px-2 py-0.5 text-xs font-semibold text-[#1D5200]"
                                >
                                    +{{ user.direct_permissions.length }} directo(s)
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-katoki-gray">
                            {{ user.last_login_at || 'Nunca' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button
                                type="button"
                                class="rounded-lg border border-katoki-green/40 px-3 py-1.5 text-xs font-semibold text-katoki-forest transition hover:bg-[#EBF5E6]"
                                @click="openEditForm(user)"
                            >
                                Editar
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
