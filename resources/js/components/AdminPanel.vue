<script setup>
import { computed, ref } from 'vue';
import AdminAuditTab from './admin/AdminAuditTab.vue';
import AdminRolesTab from './admin/AdminRolesTab.vue';
import AdminUsersTab from './admin/AdminUsersTab.vue';

const props = defineProps({
    canManageUsers: { type: Boolean, default: false },
    canManageRoles: { type: Boolean, default: false },
    canViewAudit: { type: Boolean, default: false },
});

const defaultTab = computed(() => {
    if (props.canManageUsers) {
        return 'users';
    }

    if (props.canManageRoles) {
        return 'roles';
    }

    return 'audit';
});

const activeTab = ref(defaultTab.value);
</script>

<template>
    <section aria-label="Panel administrativo">
        <div class="mb-6">
            <p class="text-sm font-semibold tracking-[0.16em] text-katoki-green">PANEL ADMINISTRATIVO</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-katoki-blue">Control de Acceso y Auditoría</h1>
        </div>

        <div class="flex flex-wrap gap-2 border-b border-katoki-green/20">
            <button
                v-if="canManageUsers"
                type="button"
                class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                :class="activeTab === 'users' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'"
                @click="activeTab = 'users'"
            >
                Usuarios
            </button>
            <button
                v-if="canManageRoles"
                type="button"
                class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                :class="activeTab === 'roles' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'"
                @click="activeTab = 'roles'"
            >
                Roles y Permisos
            </button>
            <button
                v-if="canViewAudit"
                type="button"
                class="rounded-t-xl px-5 py-3 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-katoki-lime/30"
                :class="activeTab === 'audit' ? 'bg-katoki-blue text-white' : 'text-katoki-gray hover:bg-katoki-forest/5'"
                @click="activeTab = 'audit'"
            >
                Bitácora
            </button>
        </div>

        <div class="rounded-b-3xl rounded-tr-3xl bg-white p-6 shadow-[0_20px_60px_-25px_rgba(7,29,73,0.2)] ring-1 ring-katoki-green/20 sm:p-8">
            <AdminUsersTab v-if="activeTab === 'users' && canManageUsers" />
            <AdminRolesTab v-else-if="activeTab === 'roles' && canManageRoles" />
            <AdminAuditTab v-else-if="activeTab === 'audit' && canViewAudit" />
        </div>
    </section>
</template>
