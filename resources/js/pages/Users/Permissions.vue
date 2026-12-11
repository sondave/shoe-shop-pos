<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { errorClass } from '@/lib/form-errors';
import { Head, useForm } from '@inertiajs/vue3';
import { CircleCheck, Search, ShieldCheck, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Permission = {
    id: number;
    name: string;
    group: string;
    description: string | null;
    roles_count: number;
};
type PermissionGroup = { name: string; permissions: Permission[] };

const props = defineProps<{
    groups: PermissionGroup[];
    protectedNames: string[];
}>();

const modalOpen = ref(false);
const editingPermission = ref<Permission | null>(null);
const searchTerm = ref('');
const groupFilter = ref('');
const usageFilter = ref<'all' | 'assigned' | 'unassigned'>('all');
const form = useForm({
    name: '',
    group: '',
    description: '',
});
const allPermissions = computed(() => props.groups.flatMap((group) => group.permissions));
const groupNames = computed(() => props.groups.map((group) => group.name));
const permissionSummary = computed(() => ({
    total: allPermissions.value.length,
    assigned: allPermissions.value.filter((permission) => permission.roles_count > 0).length,
    protected: allPermissions.value.filter((permission) => props.protectedNames.includes(permission.name)).length,
}));
const visiblePermissions = computed(() => {
    const search = searchTerm.value.trim().toLowerCase();
    let visibleGroupIndex = 0;

    return props.groups.flatMap((group) => {
        const permissions = group.permissions.filter((permission) => {
            const matchesSearch = `${permission.name} ${permission.description ?? ''} ${group.name}`.toLowerCase().includes(search);
            const matchesGroup = groupFilter.value === '' || group.name === groupFilter.value;
            const matchesUsage =
                usageFilter.value === 'all' || (usageFilter.value === 'assigned' ? permission.roles_count > 0 : permission.roles_count === 0);

            return matchesSearch && matchesGroup && matchesUsage;
        });
        const isGroupStriped = visibleGroupIndex % 2 === 0;

        if (permissions.length > 0) {
            visibleGroupIndex += 1;
        }

        return permissions.map((permission) => ({ ...permission, group: group.name, isGroupStriped }));
    });
});
const visiblePermissionCount = computed(() => visiblePermissions.value.length);
const hasPermissionFilters = computed(() => searchTerm.value.trim() !== '' || groupFilter.value !== '' || usageFilter.value !== 'all');
const isNameProtected = computed(() => editingPermission.value !== null && props.protectedNames.includes(editingPermission.value.name));

function clearPermissionFilters() {
    searchTerm.value = '';
    groupFilter.value = '';
    usageFilter.value = 'all';
}

function startCreate() {
    editingPermission.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function startEdit(permission: Permission) {
    editingPermission.value = permission;
    form.clearErrors();
    form.name = permission.name;
    form.group = permission.group;
    form.description = permission.description ?? '';
    modalOpen.value = true;
}

function submit() {
    const options = { onSuccess: () => (modalOpen.value = false) };

    if (editingPermission.value) {
        form.put(`/permissions/${editingPermission.value.id}`, options);
    } else {
        form.post('/permissions', options);
    }
}
</script>

<template>
    <Head title="Permissions" />
    <AppLayout>
        <div class="container-fluid permissions-page py-4">
            <header class="permissions-page-header">
                <div>
                    <span class="permissions-eyebrow"><ShieldCheck :size="15" aria-hidden="true" /> Access control</span>
                    <h1>Permissions</h1>
                    <p>Review and organize the actions that can be granted to staff roles.</p>
                </div>
                <button type="button" class="btn btn-primary permissions-add-button" @click="startCreate">
                    <span aria-hidden="true">+</span>
                    Add permission
                </button>
            </header>

            <section class="row g-3 mb-4" aria-label="Permission summary">
                <div class="col-12 col-md-4">
                    <article class="permission-stat-card">
                        <span class="permission-stat-icon"><ShieldCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Total permissions</span>
                            <strong>{{ permissionSummary.total }}</strong>
                            <small>{{ props.groups.length }} {{ props.groups.length === 1 ? 'group' : 'groups' }} configured</small>
                        </div>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="permission-stat-card">
                        <span class="permission-stat-icon is-assigned"><CircleCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Assigned to roles</span>
                            <strong>{{ permissionSummary.assigned }}</strong>
                            <small>Permissions currently in use</small>
                        </div>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="permission-stat-card">
                        <span class="permission-stat-icon is-protected"><ShieldCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Protected system permissions</span>
                            <strong>{{ permissionSummary.protected }}</strong>
                            <small>Names locked against changes</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="permissions-panel" aria-labelledby="permissions-list-heading">
                <div class="permissions-panel-heading">
                    <div>
                        <h2 id="permissions-list-heading">Permission catalog</h2>
                        <p>Search by permission, description, or group and filter by role usage.</p>
                    </div>
                    <span class="permissions-result-count">
                        {{ visiblePermissionCount }} of {{ permissionSummary.total }}
                        {{ permissionSummary.total === 1 ? 'permission' : 'permissions' }}
                    </span>
                </div>

                <div class="permissions-toolbar">
                    <label class="permission-search-field">
                        <Search :size="17" aria-hidden="true" />
                        <span class="visually-hidden">Search permissions</span>
                        <input v-model="searchTerm" type="search" placeholder="Search name, description, or group..." />
                        <button v-if="searchTerm" type="button" aria-label="Clear permission search" @click="searchTerm = ''">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </label>
                    <label class="permission-filter-field">
                        <span>Group</span>
                        <select v-model="groupFilter" aria-label="Filter by group">
                            <option value="">All groups</option>
                            <option v-for="groupName in groupNames" :key="groupName" :value="groupName">{{ groupName }}</option>
                        </select>
                    </label>
                    <label class="permission-filter-field">
                        <span>Role usage</span>
                        <select v-model="usageFilter" aria-label="Filter by role usage">
                            <option value="all">All permissions</option>
                            <option value="assigned">Assigned</option>
                            <option value="unassigned">Unassigned</option>
                        </select>
                    </label>
                    <button v-if="hasPermissionFilters" type="button" class="permission-clear-filters" @click="clearPermissionFilters">
                        Clear filters
                    </button>
                </div>

                <div class="table-responsive permission-table-wrap">
                    <table class="permission-table mb-0 table align-middle">
                        <caption class="visually-hidden">
                            Permissions grouped by access category
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Group</th>
                                <th scope="col">Permission</th>
                                <th scope="col">Description</th>
                                <th scope="col">Role usage</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="permission in visiblePermissions"
                                :key="permission.id"
                                :class="{ 'permission-group-striped': permission.isGroupStriped }"
                            >
                                <td>
                                    <span class="permission-group-badge">{{ permission.group }}</span>
                                </td>
                                <td>
                                    <div class="permission-name-cell">
                                        <strong>{{ permission.name }}</strong>
                                        <span v-if="props.protectedNames.includes(permission.name)" class="permission-protected-badge"> System </span>
                                    </div>
                                </td>
                                <td class="permission-description">{{ permission.description || 'No description provided' }}</td>
                                <td>
                                    <span class="permission-role-usage">
                                        <strong>{{ permission.roles_count }}</strong>
                                        {{ permission.roles_count === 1 ? 'role' : 'roles' }}
                                    </span>
                                </td>
                                <td class="text-nowrap text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        :title="
                                            props.protectedNames.includes(permission.name)
                                                ? 'Edit details; the system permission name is protected'
                                                : 'Edit permission'
                                        "
                                        @click="startEdit(permission)"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="visiblePermissionCount === 0">
                                <td colspan="5" class="permission-empty-cell">
                                    <div class="permission-empty-state">
                                        <strong>
                                            {{ permissionSummary.total === 0 ? 'No permissions configured yet' : 'No matching permissions' }}
                                        </strong>
                                        <span>
                                            {{
                                                permissionSummary.total === 0
                                                    ? 'Add a permission to define an action that can be granted to roles.'
                                                    : 'Try a different search or adjust the selected filters.'
                                            }}
                                        </span>
                                        <button
                                            v-if="permissionSummary.total > 0 && hasPermissionFilters"
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary mt-2"
                                            @click="clearPermissionFilters"
                                        >
                                            Clear filters
                                        </button>
                                        <button
                                            v-else-if="permissionSummary.total === 0"
                                            type="button"
                                            class="btn btn-sm btn-primary mt-2"
                                            @click="startCreate"
                                        >
                                            Add permission
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <StaticModal v-model="modalOpen" :title="editingPermission ? 'Edit permission' : 'Create permission'" size="md">
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label class="form-label" for="permission-name">Name</label>
                        <input
                            id="permission-name"
                            v-model="form.name"
                            class="form-control"
                            :class="errorClass(form.errors, 'name')"
                            :readonly="isNameProtected"
                        />
                        <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                        <div v-else-if="isNameProtected" class="form-text">Core application permission names cannot be changed.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="permission-group">Group</label>
                        <input
                            id="permission-group"
                            v-model="form.group"
                            list="permission-group-options"
                            class="form-control"
                            :class="errorClass(form.errors, 'group')"
                        />
                        <datalist id="permission-group-options">
                            <option v-for="groupName in groupNames" :key="groupName" :value="groupName" />
                        </datalist>
                        <div v-if="form.errors.group" class="invalid-feedback">{{ form.errors.group }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="permission-description">Description</label>
                        <textarea
                            id="permission-description"
                            v-model="form.description"
                            rows="3"
                            maxlength="2000"
                            class="form-control"
                            :class="errorClass(form.errors, 'description')"
                        />
                        <div v-if="form.errors.description" class="invalid-feedback">{{ form.errors.description }}</div>
                        <div v-else class="permission-description-count">{{ form.description.length }} / 2000 characters</div>
                    </div>
                    <div class="d-flex justify-content-end mt-4 gap-2">
                        <button type="button" class="btn btn-light" @click="modalOpen = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : 'Save permission' }}
                        </button>
                    </div>
                </form>
            </StaticModal>
        </div>
    </AppLayout>
</template>

<style scoped>
.permissions-page {
    --permissions-accent: #78283d;
    --permissions-ink: #38252c;
    --permissions-muted: #817873;
    --permissions-border: #ece5df;
}

.permissions-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.permissions-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--permissions-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.permissions-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--permissions-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.permissions-page-header p {
    margin: 0.45rem 0 0;
    color: var(--permissions-muted);
    font-size: 0.88rem;
}

.permissions-add-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    border-color: var(--permissions-accent);
    border-radius: 0.75rem;
    background: var(--permissions-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.permissions-add-button:hover,
.permissions-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.permissions-add-button > span {
    font-size: 1.15rem;
    font-weight: 400;
    line-height: 0.9;
}

.permission-stat-card {
    display: flex;
    height: 100%;
    min-height: 7.1rem;
    align-items: flex-start;
    gap: 0.9rem;
    padding: 1.1rem;
    border: 1px solid var(--permissions-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.04);
}

.permission-stat-icon {
    display: grid;
    width: 2.5rem;
    height: 2.5rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--permissions-accent);
    background: #f7edf0;
}

.permission-stat-icon.is-assigned {
    color: #198754;
    background: #eaf6ef;
}

.permission-stat-icon.is-protected {
    color: #a36324;
    background: #fbf2e7;
}

.permission-stat-card > div {
    display: grid;
    gap: 0.14rem;
}

.permission-stat-card > div > span {
    color: var(--permissions-muted);
    font-size: 0.68rem;
    font-weight: 650;
    line-height: 1.2;
}

.permission-stat-card strong {
    color: var(--permissions-ink);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
}

.permission-stat-card small {
    margin-top: 0.15rem;
    color: var(--permissions-muted);
    font-size: 0.7rem;
}

.permissions-panel {
    overflow: hidden;
    border: 1px solid var(--permissions-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.permissions-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.permissions-panel-heading h2 {
    margin: 0;
    color: var(--permissions-ink);
    font-size: 1rem;
    font-weight: 750;
}

.permissions-panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--permissions-muted);
    font-size: 0.76rem;
}

.permissions-result-count {
    flex: 0 0 auto;
    padding: 0.4rem 0.7rem;
    border: 1px solid var(--permissions-border);
    border-radius: 999px;
    color: var(--permissions-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.permissions-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.7rem;
    padding: 0 1.25rem 1rem;
}

.permission-search-field {
    display: flex;
    min-width: min(100%, 16rem);
    flex: 1 1 18rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0 0.75rem;
    border: 1px solid var(--permissions-border);
    border-radius: 0.7rem;
    color: #958b85;
    background: #fff;
}

.permission-search-field:focus-within,
.permission-filter-field:focus-within {
    border-color: #b77c8b;
    box-shadow: 0 0 0 0.18rem rgba(120, 40, 61, 0.1);
}

.permission-search-field input {
    width: 100%;
    min-width: 0;
    height: 2.55rem;
    padding: 0;
    border: 0;
    outline: 0;
    color: var(--permissions-ink);
    background: transparent;
    font-size: 0.78rem;
}

.permission-search-field input::placeholder {
    color: #a59c96;
}

.permission-search-field button {
    display: grid;
    width: 1.7rem;
    height: 1.7rem;
    flex: 0 0 auto;
    place-items: center;
    border: 0;
    border-radius: 50%;
    color: var(--permissions-muted);
    background: #f6f2ef;
}

.permission-filter-field {
    display: flex;
    min-width: 9.5rem;
    align-items: center;
    gap: 0.45rem;
    padding: 0 0.65rem;
    border: 1px solid var(--permissions-border);
    border-radius: 0.7rem;
    background: #fff;
}

.permission-filter-field > span {
    color: var(--permissions-muted);
    font-size: 0.7rem;
    font-weight: 650;
    white-space: nowrap;
}

.permission-filter-field select {
    min-width: 5.2rem;
    height: 2.55rem;
    padding: 0 1.2rem 0 0;
    border: 0;
    outline: 0;
    color: var(--permissions-ink);
    background-color: transparent;
    font-size: 0.75rem;
}

.permission-clear-filters {
    padding: 0.45rem 0.25rem;
    border: 0;
    color: var(--permissions-accent);
    background: transparent;
    font-size: 0.74rem;
    font-weight: 700;
}

.permission-table-wrap {
    overflow-x: auto;
}

.permission-table {
    width: 100%;
    min-width: 32rem;
    table-layout: fixed;
}

.permission-table th:nth-child(1),
.permission-table td:nth-child(1) {
    width: 20%;
}

.permission-table th:nth-child(2),
.permission-table td:nth-child(2) {
    width: 26%;
}

.permission-table th:nth-child(3),
.permission-table td:nth-child(3) {
    width: 25%;
}

.permission-table th:nth-child(4),
.permission-table td:nth-child(4) {
    width: 14%;
}

.permission-table th:nth-child(5),
.permission-table td:nth-child(5) {
    width: 15%;
}

.permission-table thead th {
    padding: 0.72rem 1rem;
    border-bottom: 1px solid var(--permissions-border);
    color: var(--permissions-muted);
    background: #fff;
    font-size: 0.64rem;
    font-weight: 750;
    letter-spacing: 0.055em;
    text-transform: uppercase;
    white-space: nowrap;
}

.permission-table tbody td {
    padding: 0.82rem 0.7rem;
    border-bottom-color: #f0ebe7;
    color: var(--permissions-ink);
    font-size: 0.76rem;
}

.permission-table tbody tr.permission-group-striped > td {
    background-color: #faf6f4;
}

.permission-table tbody tr:last-child td {
    border-bottom: 0;
}

.permission-name-cell {
    display: flex;
    min-width: 0;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.45rem;
}

.permission-name-cell strong {
    color: var(--permissions-ink);
    font-size: 0.76rem;
    font-weight: 750;
    overflow-wrap: anywhere;
}

.permission-group-badge {
    display: inline-flex;
    padding: 0.28rem 0.55rem;
    border: 1px solid #eee7e2;
    border-radius: 999px;
    color: #61504a;
    background: #faf7f5;
    font-size: 0.66rem;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.permission-protected-badge {
    padding: 0.12rem 0.38rem;
    border-radius: 999px;
    color: #8a571f;
    background: #fbf2e7;
    font-size: 0.57rem;
    font-weight: 750;
    white-space: nowrap;
}

.permission-description {
    max-width: 25rem;
    color: var(--permissions-muted) !important;
    overflow-wrap: anywhere;
}

.permission-role-usage {
    color: var(--permissions-muted);
    white-space: nowrap;
}

.permission-role-usage strong {
    color: var(--permissions-ink);
    font-size: 0.82rem;
}

.permission-empty-state {
    display: grid;
    justify-items: center;
    gap: 0.35rem;
    padding: 3.2rem 1rem;
    color: var(--permissions-muted);
    text-align: center;
}

.permission-table .permission-empty-cell {
    padding: 0;
    border: 0;
}

.permission-empty-state strong {
    color: var(--permissions-ink);
    font-size: 0.9rem;
}

.permission-empty-state span {
    font-size: 0.76rem;
}

.permission-description-count {
    margin-top: 0.3rem;
    color: var(--permissions-muted);
    font-size: 0.68rem;
    text-align: right;
}

:global(.dark) .permissions-page {
    --permissions-ink: #f3e9e5;
    --permissions-muted: #b8aaa4;
    --permissions-border: #46373b;
}

:global(.dark) .permission-stat-card,
:global(.dark) .permissions-panel {
    background: #241e20;
}

:global(.dark) .permissions-result-count,
:global(.dark) .permission-group-badge {
    background: #2b2326;
}

:global(.dark) .permission-search-field,
:global(.dark) .permission-filter-field {
    border-color: var(--permissions-border);
    background: #241e20;
}

:global(.dark) .permission-search-field input,
:global(.dark) .permission-filter-field select {
    color: var(--permissions-ink);
}

:global(.dark) .permission-group-badge {
    border-color: var(--permissions-border);
    color: #e0d2cc;
}

:global(.dark) .permission-table thead th {
    background: #241e20;
}

:global(.dark) .permission-table tbody tr.permission-group-striped > td {
    background-color: #2b2326;
}

@media (max-width: 575.98px) {
    .permissions-page-header {
        align-items: flex-start;
    }

    .permissions-page-header p {
        max-width: 17rem;
    }

    .permissions-add-button {
        min-height: 2.55rem;
        padding: 0.55rem 0.7rem;
    }

    .permissions-panel-heading {
        align-items: flex-start;
        padding: 1rem;
    }

    .permissions-result-count {
        padding: 0.35rem 0.5rem;
    }

    .permissions-toolbar {
        padding: 0 1rem 1rem;
    }
}
</style>
