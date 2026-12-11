<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { errorClass } from '@/lib/form-errors';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CircleCheck, Search, ShieldCheck, UserRound, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Permission = { id: number; name: string; description: string | null };
type PermissionGroup = { name: string; permissions: Permission[] };
type RoleItem = {
    id: number;
    name: string;
    users_count: number;
    permissions_count: number;
    permission_ids: number[];
    can_edit: boolean;
};

const props = defineProps<{
    roles: RoleItem[];
    permissionGroups: PermissionGroup[];
}>();

const modalOpen = ref(false);
const editingRole = ref<RoleItem | null>(null);
const searchTerm = ref('');
const assignmentFilter = ref<'all' | 'assigned' | 'unassigned'>('all');
const form = useForm({
    name: '',
    permission_ids: [] as number[],
});
const isProtectedRole = computed(() => editingRole.value?.name === 'Super Admin');
const totalPermissionCount = computed(() => props.permissionGroups.reduce((total, group) => total + group.permissions.length, 0));
const roleSummary = computed(() => ({
    total: props.roles.length,
    assigned: props.roles.filter((role) => role.users_count > 0).length,
    assignments: props.roles.reduce((total, role) => total + role.users_count, 0),
}));
const visibleRoles = computed(() => {
    const search = searchTerm.value.trim().toLowerCase();

    return props.roles.filter((role) => {
        const matchesSearch = role.name.toLowerCase().includes(search);
        const matchesAssignment =
            assignmentFilter.value === 'all' || (assignmentFilter.value === 'assigned' ? role.users_count > 0 : role.users_count === 0);

        return matchesSearch && matchesAssignment;
    });
});
const hasRoleFilters = computed(() => searchTerm.value.trim() !== '' || assignmentFilter.value !== 'all');

function clearRoleFilters() {
    searchTerm.value = '';
    assignmentFilter.value = 'all';
}

function permissionCoverage(role: RoleItem): number {
    if (totalPermissionCount.value === 0) {
        return 0;
    }

    return Math.round((Math.min(role.permissions_count, totalPermissionCount.value) / totalPermissionCount.value) * 100);
}

function startCreate() {
    editingRole.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function startEdit(role: RoleItem) {
    if (!role.can_edit) return;
    editingRole.value = role;
    form.clearErrors();
    form.name = role.name;
    form.permission_ids = [...role.permission_ids];
    modalOpen.value = true;
}

function groupSelected(group: PermissionGroup): boolean {
    return group.permissions.length > 0 && group.permissions.every((permission) => form.permission_ids.includes(permission.id));
}

function toggleGroup(group: PermissionGroup) {
    const groupIds = group.permissions.map((permission) => permission.id);
    form.permission_ids = groupSelected(group)
        ? form.permission_ids.filter((id) => !groupIds.includes(id))
        : [...new Set([...form.permission_ids, ...groupIds])];
}

function submit() {
    const options = { onSuccess: () => (modalOpen.value = false) };

    if (editingRole.value) {
        form.put(`/roles/${editingRole.value.id}`, options);
    } else {
        form.post('/roles', options);
    }
}

function remove(role: RoleItem) {
    if (role.name === 'Super Admin') return;

    if (window.confirm(`Delete the ${role.name} role?`)) {
        router.delete(`/roles/${role.id}`);
    }
}
</script>

<template>
    <Head title="Roles" />
    <AppLayout>
        <div class="container-fluid roles-page py-4">
            <header class="roles-page-header">
                <div>
                    <span class="roles-eyebrow"><ShieldCheck :size="15" aria-hidden="true" /> Access control</span>
                    <h1>Roles</h1>
                    <p>Define permission profiles and manage how they are assigned to staff.</p>
                </div>
                <button type="button" class="btn btn-primary roles-add-button" @click="startCreate">
                    <span aria-hidden="true">+</span>
                    Add role
                </button>
            </header>

            <section class="row g-3 mb-4" aria-label="Role summary">
                <div class="col-12 col-md-4">
                    <article class="role-stat-card">
                        <span class="role-stat-icon"><ShieldCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Total roles</span>
                            <strong>{{ roleSummary.total }}</strong>
                            <small>Roles configured</small>
                        </div>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="role-stat-card">
                        <span class="role-stat-icon is-assigned"><UserRound :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Role assignments</span>
                            <strong>{{ roleSummary.assignments }}</strong>
                            <small>Across {{ roleSummary.assigned }} {{ roleSummary.assigned === 1 ? 'role' : 'roles' }}</small>
                        </div>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="role-stat-card">
                        <span class="role-stat-icon is-permission"><CircleCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Available permissions</span>
                            <strong>{{ totalPermissionCount }}</strong>
                            <small>Across {{ props.permissionGroups.length }} {{ props.permissionGroups.length === 1 ? 'group' : 'groups' }}</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="roles-table-panel" aria-labelledby="roles-table-heading">
                <div class="roles-panel-heading">
                    <div>
                        <h2 id="roles-table-heading">Access profiles</h2>
                        <p>Review assigned staff and the permission coverage for each role.</p>
                    </div>
                    <span class="roles-result-count">
                        {{ visibleRoles.length }} of {{ roleSummary.total }} {{ roleSummary.total === 1 ? 'role' : 'roles' }}
                    </span>
                </div>

                <div class="roles-toolbar">
                    <label class="role-search-field">
                        <Search :size="17" aria-hidden="true" />
                        <span class="visually-hidden">Search roles</span>
                        <input v-model="searchTerm" type="search" placeholder="Search role name..." />
                        <button v-if="searchTerm" type="button" aria-label="Clear role search" @click="searchTerm = ''">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </label>
                    <label class="role-filter-field">
                        <span>Assignment</span>
                        <select v-model="assignmentFilter" aria-label="Filter by assignment">
                            <option value="all">All roles</option>
                            <option value="assigned">In use</option>
                            <option value="unassigned">Not assigned</option>
                        </select>
                    </label>
                    <button v-if="hasRoleFilters" type="button" class="role-clear-filters" @click="clearRoleFilters">Clear filters</button>
                </div>

                <div class="table-responsive roles-table-wrap">
                    <table class="roles-table mb-0 table align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Role</th>
                                <th scope="col">Assigned users</th>
                                <th scope="col">Permissions</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="role in visibleRoles" :key="role.id">
                                <td>
                                    <div class="role-identity">
                                        <span class="role-avatar" :class="{ 'is-protected': role.name === 'Super Admin' }" aria-hidden="true">
                                            {{ role.name.slice(0, 2).toUpperCase() }}
                                        </span>
                                        <span class="role-identity-copy">
                                            <strong>
                                                {{ role.name }}
                                                <span v-if="role.name === 'Super Admin'" class="role-protected-badge">System role</span>
                                            </strong>
                                            <small>
                                                {{
                                                    role.name === 'Super Admin'
                                                        ? 'Built-in administrative access'
                                                        : role.users_count > 0
                                                          ? 'Assigned to staff accounts'
                                                          : 'Ready to assign to staff'
                                                }}
                                            </small>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-user-count">
                                        {{ role.users_count }} <span class="role-cell-caption">{{ role.users_count === 1 ? 'user' : 'users' }}</span>
                                    </span>
                                </td>
                                <td>
                                    <div class="role-permission-metric">
                                        <span
                                            ><strong>{{ role.permissions_count }}</strong> of {{ totalPermissionCount }}</span
                                        >
                                        <div
                                            class="role-permission-track"
                                            role="progressbar"
                                            :aria-label="`${role.name} permission coverage`"
                                            :aria-valuenow="permissionCoverage(role)"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                        >
                                            <span :style="{ width: `${permissionCoverage(role)}%` }" />
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary me-2"
                                        :disabled="!role.can_edit"
                                        :title="role.can_edit ? 'Edit role' : 'Only a Super Admin can edit this system role'"
                                        @click="startEdit(role)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        :disabled="role.name === 'Super Admin'"
                                        :title="role.name === 'Super Admin' ? 'The system role cannot be deleted' : 'Delete role'"
                                        @click="remove(role)"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="visibleRoles.length === 0">
                                <td colspan="4" class="role-table-empty">
                                    <strong>{{ props.roles.length === 0 ? 'No roles configured yet' : 'No matching roles' }}</strong>
                                    <span>
                                        {{
                                            props.roles.length === 0
                                                ? 'Create a role to define a reusable set of staff permissions.'
                                                : 'Try a different search or assignment filter.'
                                        }}
                                    </span>
                                    <button
                                        v-if="props.roles.length > 0 && hasRoleFilters"
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary mt-2"
                                        @click="clearRoleFilters"
                                    >
                                        Clear filters
                                    </button>
                                    <button
                                        v-else-if="props.roles.length === 0"
                                        type="button"
                                        class="btn btn-sm btn-primary mt-2"
                                        @click="startCreate"
                                    >
                                        Add role
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <StaticModal v-model="modalOpen" :title="editingRole ? 'Edit role' : 'Create role'" size="md">
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label class="form-label" for="role-name">Role name</label>
                        <input
                            id="role-name"
                            v-model="form.name"
                            class="form-control"
                            :class="errorClass(form.errors, 'name')"
                            :disabled="isProtectedRole"
                        />
                        <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                        <div v-else-if="isProtectedRole" class="form-text">The built-in Super Admin role name cannot be changed.</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h6 mb-0">Permissions</h3>
                        <span class="small text-secondary">{{ form.permission_ids.length }} of {{ totalPermissionCount }} selected</span>
                    </div>
                    <div class="role-permissions-list rounded border p-2">
                        <div v-if="isProtectedRole" class="role-protected-notice" role="note">
                            All permissions are required for the Super Admin role and cannot be removed.
                        </div>
                        <section v-for="group in props.permissionGroups" :key="group.name" class="mb-3">
                            <div class="d-flex justify-content-between align-items-center border-bottom mb-2 pb-1">
                                <h4 class="small fw-semibold mb-0">{{ group.name }}</h4>
                                <button type="button" class="btn btn-sm btn-link p-0" :disabled="isProtectedRole" @click="toggleGroup(group)">
                                    {{ groupSelected(group) ? 'Deselect all' : 'Select all' }}
                                </button>
                            </div>
                            <div v-for="permission in group.permissions" :key="permission.id" class="form-check mb-2">
                                <input
                                    :id="`permission-${permission.id}`"
                                    v-model="form.permission_ids"
                                    class="form-check-input"
                                    type="checkbox"
                                    :value="permission.id"
                                    :disabled="isProtectedRole"
                                />
                                <label class="form-check-label" :for="`permission-${permission.id}`">
                                    <span class="d-block">{{ permission.name }}</span>
                                    <small v-if="permission.description" class="text-secondary">{{ permission.description }}</small>
                                </label>
                            </div>
                        </section>
                    </div>
                    <div v-if="form.errors.permission_ids" class="text-danger small mt-2">{{ form.errors.permission_ids }}</div>
                    <div class="d-flex justify-content-end mt-4 gap-2">
                        <button type="button" class="btn btn-light" @click="modalOpen = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : 'Save role' }}
                        </button>
                    </div>
                </form>
            </StaticModal>
        </div>
    </AppLayout>
</template>

<style scoped>
.roles-page {
    --roles-accent: #78283d;
    --roles-ink: #38252c;
    --roles-muted: #817873;
    --roles-border: #ece5df;
}

.roles-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.roles-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--roles-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.roles-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--roles-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.roles-page-header p {
    margin: 0.45rem 0 0;
    color: var(--roles-muted);
    font-size: 0.88rem;
}

.roles-add-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    border-color: var(--roles-accent);
    border-radius: 0.75rem;
    background: var(--roles-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.roles-add-button:hover,
.roles-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.roles-add-button > span {
    font-size: 1.15rem;
    font-weight: 400;
    line-height: 0.9;
}

.role-stat-card {
    display: flex;
    height: 100%;
    min-height: 7.1rem;
    align-items: flex-start;
    gap: 0.9rem;
    padding: 1.1rem;
    border: 1px solid var(--roles-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.04);
}

.role-stat-icon {
    display: grid;
    width: 2.5rem;
    height: 2.5rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--roles-accent);
    background: #f7edf0;
}

.role-stat-icon.is-assigned {
    color: #a36324;
    background: #fbf2e7;
}

.role-stat-icon.is-permission {
    color: #198754;
    background: #eaf6ef;
}

.role-stat-card > div {
    display: grid;
    gap: 0.14rem;
}

.role-stat-card > div > span {
    color: var(--roles-muted);
    font-size: 0.68rem;
    font-weight: 650;
    line-height: 1.2;
}

.role-stat-card strong {
    color: var(--roles-ink);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
}

.role-stat-card small {
    margin-top: 0.15rem;
    color: var(--roles-muted);
    font-size: 0.7rem;
}

.roles-table-panel {
    overflow: hidden;
    border: 1px solid var(--roles-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.roles-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.roles-panel-heading h2 {
    margin: 0;
    color: var(--roles-ink);
    font-size: 1rem;
    font-weight: 750;
}

.roles-panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--roles-muted);
    font-size: 0.76rem;
}

.roles-result-count {
    flex: 0 0 auto;
    padding: 0.4rem 0.7rem;
    border: 1px solid var(--roles-border);
    border-radius: 999px;
    color: var(--roles-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.roles-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.7rem;
    padding: 0 1.25rem 1rem;
}

.role-search-field {
    display: flex;
    min-width: min(100%, 16rem);
    flex: 1 1 18rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0 0.75rem;
    border: 1px solid var(--roles-border);
    border-radius: 0.7rem;
    color: #958b85;
    background: #fff;
}

.role-search-field:focus-within,
.role-filter-field:focus-within {
    border-color: #b77c8b;
    box-shadow: 0 0 0 0.18rem rgba(120, 40, 61, 0.1);
}

.role-search-field input {
    width: 100%;
    min-width: 0;
    height: 2.55rem;
    padding: 0;
    border: 0;
    outline: 0;
    color: var(--roles-ink);
    background: transparent;
    font-size: 0.78rem;
}

.role-search-field input::placeholder {
    color: #a59c96;
}

.role-search-field button {
    display: grid;
    width: 1.7rem;
    height: 1.7rem;
    flex: 0 0 auto;
    place-items: center;
    border: 0;
    border-radius: 50%;
    color: var(--roles-muted);
    background: #f6f2ef;
}

.role-filter-field {
    display: flex;
    min-width: 9.5rem;
    align-items: center;
    gap: 0.45rem;
    padding: 0 0.65rem;
    border: 1px solid var(--roles-border);
    border-radius: 0.7rem;
    background: #fff;
}

.role-filter-field > span {
    color: var(--roles-muted);
    font-size: 0.7rem;
    font-weight: 650;
}

.role-filter-field select {
    min-width: 5.2rem;
    height: 2.55rem;
    padding: 0 1.2rem 0 0;
    border: 0;
    outline: 0;
    color: var(--roles-ink);
    background-color: transparent;
    font-size: 0.75rem;
}

.role-clear-filters {
    padding: 0.45rem 0.25rem;
    border: 0;
    color: var(--roles-accent);
    background: transparent;
    font-size: 0.74rem;
    font-weight: 700;
}

.roles-table-wrap {
    border-top: 1px solid var(--roles-border);
}

.roles-table {
    min-width: 48rem;
}

.roles-table thead th {
    padding: 0.8rem 1rem;
    border-bottom: 1px solid var(--roles-border);
    color: var(--roles-muted);
    background: #fcfaf9;
    font-size: 0.66rem;
    font-weight: 750;
    letter-spacing: 0.055em;
    text-transform: uppercase;
    white-space: nowrap;
}

.roles-table tbody td {
    padding: 0.9rem 1rem;
    border-bottom-color: #f0ebe7;
    color: var(--roles-ink);
    font-size: 0.78rem;
}

.roles-table tbody tr:last-child td {
    border-bottom: 0;
}

.role-identity {
    display: flex;
    min-width: 14rem;
    align-items: center;
    gap: 0.7rem;
}

.role-avatar {
    display: grid;
    width: 2.45rem;
    height: 2.45rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--roles-accent);
    background: #f7edf0;
    font-size: 0.7rem;
    font-weight: 800;
}

.role-avatar.is-protected {
    color: #a36324;
    background: #fbf2e7;
}

.role-identity-copy {
    display: grid;
    min-width: 0;
    gap: 0.15rem;
}

.role-identity-copy strong {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.4rem;
    color: var(--roles-ink);
    font-size: 0.79rem;
    font-weight: 750;
}

.role-identity-copy small {
    color: var(--roles-muted);
    font-size: 0.71rem;
}

.role-protected-badge {
    padding: 0.12rem 0.38rem;
    border-radius: 999px;
    color: #8a571f;
    background: #fbf2e7;
    font-size: 0.58rem;
    font-weight: 750;
    white-space: nowrap;
}

.role-user-count {
    color: var(--roles-ink);
    font-size: 0.85rem;
    font-weight: 750;
}

.role-cell-caption {
    margin-left: 0.3rem;
    color: var(--roles-muted);
    font-size: 0.7rem;
}

.role-permission-metric {
    display: grid;
    width: min(100%, 10rem);
    gap: 0.4rem;
    color: var(--roles-muted);
    font-size: 0.68rem;
}

.role-permission-metric strong {
    color: var(--roles-ink);
    font-size: 0.74rem;
}

.role-permission-track {
    height: 0.35rem;
    overflow: hidden;
    border-radius: 999px;
    background: #f0e9e5;
}

.role-permission-track > span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--roles-accent);
    transition: width 180ms ease;
}

.roles-table .role-table-empty {
    padding: 3.2rem 1rem;
    color: var(--roles-muted);
    text-align: center;
}

.role-table-empty strong,
.role-table-empty span {
    display: block;
}

.role-table-empty strong {
    margin-bottom: 0.35rem;
    color: var(--roles-ink);
    font-size: 0.9rem;
}

.role-table-empty span {
    font-size: 0.76rem;
}

.role-permissions-list {
    max-height: 50vh;
    overflow-y: auto;
}

.role-protected-notice {
    margin-bottom: 0.75rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid #f0dfc9;
    border-radius: 0.55rem;
    color: #7d541f;
    background: #fff8ed;
    font-size: 0.76rem;
}

:global(.dark) .roles-page {
    --roles-ink: #f3e9e5;
    --roles-muted: #b8aaa4;
    --roles-border: #46373b;
}

:global(.dark) .role-stat-card,
:global(.dark) .roles-table-panel {
    background: #241e20;
}

:global(.dark) .roles-result-count,
:global(.dark) .roles-table thead th {
    background: #2b2326;
}

:global(.dark) .role-search-field,
:global(.dark) .role-filter-field {
    border-color: var(--roles-border);
    background: #241e20;
}

:global(.dark) .role-search-field input,
:global(.dark) .role-filter-field select {
    color: var(--roles-ink);
}

:global(.dark) .role-permission-track {
    background: #46373b;
}

:global(.dark) .role-protected-notice {
    border-color: #66503a;
    color: #f0d7b4;
    background: #3a2f24;
}

@media (max-width: 575.98px) {
    .roles-page-header {
        align-items: flex-start;
    }

    .roles-page-header p {
        max-width: 17rem;
    }

    .roles-add-button {
        min-height: 2.55rem;
        padding: 0.55rem 0.7rem;
    }

    .roles-panel-heading {
        align-items: flex-start;
        padding: 1rem;
    }

    .roles-result-count {
        padding: 0.35rem 0.5rem;
    }

    .roles-toolbar {
        padding: 0 1rem 1rem;
    }
}
</style>
