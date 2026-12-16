<script setup>
import { computed, onMounted, ref } from 'vue';
import { adminRequest, groupPermissionsByModule } from '../../composables/useAdminApi';

const roles = ref([]);
const permissionCatalog = ref([]);
const loading = ref(false);
const saving = ref(false);
const error = ref('');
const formError = ref('');
const successMessage = ref('');

const creating = ref(false);
const editingRole = ref(null);
const roleName = ref('');
const selectedPermissions = ref([]);

const permissionGroups = computed(() => groupPermissionsByModule(permissionCatalog.value));
const permissionLabelMap = computed(() => Object.fromEntries(
    permissionCatalog.value.map((item) => [item.name, item.label]),
));

async function loadRoles() {
    loading.value = true;
    error.value = '';

    try {
        const data = await adminRequest('/api/admin/roles');

        if (!data) {
            return;
        }

        roles.value = data.roles || [];
        permissionCatalog.value = data.permission_catalog || [];
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}

function startCreateRole() {
    creating.value = true;
    editingRole.value = null;
    roleName.value = '';
    selectedPermissions.value = ['associates.search'];
    formError.value = '';
    successMessage.value = '';
}

function startEditRole(role) {
    creating.value = false;
    editingRole.value = role;
    roleName.value = role.name;
    selectedPermissions.value = [...(role.permissions || [])];
    formError.value = '';
    successMessage.value = '';
}

function cancelEditor() {
    creating.value = false;
    editingRole.value = null;
    formError.value = '';
}

function isLockedPermission(permName) {
    return editingRole.value?.name === 'administrador'
        && (permName === 'users.manage' || permName === 'roles.manage');
}

function togglePermission(permName) {
    if (isLockedPermission(permName)) {
        return;
    }

    if (selectedPermissions.value.includes(permName)) {
        selectedPermissions.value = selectedPermissions.value.filter((item) => item !== permName);
    } else {
        selectedPermissions.value = [...selectedPermissions.value, permName];
    }
}

async function saveRole() {
    formError.value = '';
    successMessage.value = '';
    saving.value = true;

    try {
        if (creating.value) {
            await adminRequest('/api/admin/roles', {
                method: 'POST',
                body: {
                    name: roleName.value,
                    permissions: selectedPermissions.value,
                },
            });
            successMessage.value = 'Rol creado correctamente.';
        } else if (editingRole.value) {
            await adminRequest(`/api/admin/roles/${editingRole.value.id}`, {
                method: 'PUT',
                body: {
                    permissions: selectedPermissions.value,
                },
            });
            successMessage.value = `Permisos actualizados para el rol ${editingRole.value.name}.`;
        }

        creating.value = false;
        editingRole.value = null;
        await loadRoles();
    } catch (exception) {
        formError.value = exception.message;
    } finally {
        saving.value = false;
    }
}

onMounted(loadRoles);
</script>

<template>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-semibold text-katoki-blue">Roles y Permisos</h2>
                <p class="mt-1 text-sm text-katoki-gray">
                    Define qué módulos y acciones incluye cada rol (Créditos, Ahorros, Descargas PDF, Reimpresión o Administración).
                </p>
            </div>
            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl bg-katoki-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-katoki-forest focus:outline-none focus:ring-4 focus:ring-katoki-lime/40"
                @click="startCreateRole"
            >
                + Nuevo rol
            </button>
        </div>

        <p v-if="successMessage" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ successMessage }}
        </p>
        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ error }}
        </p>

        <!-- Editor de rol -->
        <section v-if="creating || editingRole" class="rounded-2xl border border-katoki-green/30 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-stone-200 pb-4">
                <h3 class="text-lg font-semibold text-katoki-blue">
                    {{ creating ? 'Crear nuevo rol' : `Editar permisos de: ${editingRole.name}` }}
                </h3>
                <button type="button" class="text-sm font-medium text-katoki-gray hover:text-katoki-blue" @click="cancelEditor">
                    Cancelar
                </button>
            </div>

            <form class="mt-5 flex flex-col gap-5" @submit.prevent="saveRole">
                <div v-if="creating" class="max-w-md">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-katoki-gray">Nombre del rol</label>
                    <input
                        v-model="roleName"
                        type="text"
                        required
                        class="w-full rounded-xl border border-katoki-gray/35 px-3.5 py-2.5 text-sm outline-none focus:border-katoki-green focus:ring-2 focus:ring-katoki-lime/30"
                        placeholder="Ej. Auditor Interno"
                    />
                </div>

                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="group in permissionGroups" :key="group.module" class="rounded-xl border border-stone-200 bg-stone-50 p-3.5">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-katoki-green">{{ group.module }}</p>
                        <div class="flex flex-col gap-2">
                            <label
                                v-for="perm in group.items"
                                :key="perm.name"
                                class="flex items-start gap-2.5 text-sm"
                                :class="isLockedPermission(perm.name) ? 'cursor-default opacity-80' : 'cursor-pointer'"
                            >
                                <input
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 accent-katoki-green"
                                    :checked="selectedPermissions.includes(perm.name)"
                                    :disabled="isLockedPermission(perm.name)"
                                    @change="togglePermission(perm.name)"
                                />
                                <span class="flex flex-col">
                                    <span class="font-medium text-katoki-blue">{{ perm.label }}</span>
                                    <span class="text-xs text-katoki-gray">{{ perm.description }}</span>
                                </span>
                            </label>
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
                        @click="cancelEditor"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="rounded-xl bg-katoki-green px-5 py-2 text-sm font-semibold text-white transition hover:bg-katoki-forest disabled:opacity-60"
                    >
                        {{ saving ? 'Guardando…' : (creating ? 'Crear rol' : 'Guardar permisos') }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Tarjetas de roles -->
        <div v-if="loading" class="py-8 text-center text-sm text-katoki-gray">Cargando roles…</div>
        <div v-else class="grid gap-4 md:grid-cols-2">
            <article
                v-for="role in roles"
                :key="role.id"
                class="flex flex-col justify-between gap-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm"
            >
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-semibold text-katoki-blue">{{ role.name }}</h3>
                            <span
                                v-if="role.is_system"
                                class="rounded bg-stone-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-katoki-gray"
                            >
                                Base
                            </span>
                        </div>
                        <span class="text-xs font-medium text-katoki-gray">{{ role.users_count }} usuario(s)</span>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <span
                            v-for="perm in role.permissions"
                            :key="perm"
                            class="rounded-full bg-[#EBF5E6] px-2.5 py-0.5 text-xs font-medium text-[#1D5200]"
                        >
                            {{ permissionLabelMap[perm] || perm }}
                        </span>
                        <span v-if="!role.permissions.length" class="text-xs text-katoki-gray">Sin permisos asignados</span>
                    </div>
                </div>

                <div class="flex justify-end border-t border-stone-100 pt-3">
                    <button
                        type="button"
                        class="rounded-lg border border-katoki-green/40 px-3 py-1.5 text-xs font-semibold text-katoki-forest transition hover:bg-[#EBF5E6]"
                        @click="startEditRole(role)"
                    >
                        Configurar permisos
                    </button>
                </div>
            </article>
        </div>
    </div>
</template>
