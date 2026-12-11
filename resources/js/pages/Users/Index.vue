<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { errorClass } from '@/lib/form-errors';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { CircleCheck, CircleX, Search, ShieldCheck, UserRound, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type StaffUser = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    roles: string[];
};
type RoleOption = { id: number; name: string };

const props = defineProps<{
    users: StaffUser[];
    roles: RoleOption[];
}>();

const page = usePage();
const currentUserId = Number(page.props.auth.user?.id ?? 0);
const modalOpen = ref(false);
const editingUser = ref<StaffUser | null>(null);
const searchTerm = ref('');
const roleFilter = ref('');
const statusFilter = ref<'all' | 'active' | 'inactive'>('all');
const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
    is_active: true,
});

const userOverview = computed(() => ({
    total: props.users.length,
    active: props.users.filter((user) => user.is_active).length,
    inactive: props.users.filter((user) => !user.is_active).length,
}));
const availableUserRoles = computed(() =>
    [...new Set(props.users.flatMap((user) => user.roles))].sort((firstRole, secondRole) => firstRole.localeCompare(secondRole)),
);
const visibleUsers = computed(() => {
    const search = searchTerm.value.trim().toLowerCase();

    return props.users.filter((user) => {
        const matchesSearch = `${user.name} ${user.email} ${user.roles.join(' ')}`.toLowerCase().includes(search);
        const matchesRole = roleFilter.value === '' || user.roles.includes(roleFilter.value);
        const matchesStatus = statusFilter.value === 'all' || (statusFilter.value === 'active' ? user.is_active : !user.is_active);

        return matchesSearch && matchesRole && matchesStatus;
    });
});
const hasUserFilters = computed(() => searchTerm.value.trim() !== '' || roleFilter.value !== '' || statusFilter.value !== 'all');

function clearUserFilters() {
    searchTerm.value = '';
    roleFilter.value = '';
    statusFilter.value = 'all';
}

function userInitials(name: string): string {
    return (
        name
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((word) => word.charAt(0))
            .join('')
            .toUpperCase() || '?'
    );
}

function startCreate() {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    modalOpen.value = true;
}

function startEdit(user: StaffUser) {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.password_confirmation = '';
    form.role = user.roles[0] ?? '';
    form.is_active = user.is_active;
    modalOpen.value = true;
}

function submit() {
    const options = {
        onSuccess: () => {
            modalOpen.value = false;
            form.reset('password', 'password_confirmation');
        },
    };

    if (editingUser.value) {
        form.put(`/users/${editingUser.value.id}`, options);
    } else {
        form.post('/users', options);
    }
}

function remove(user: StaffUser) {
    if (window.confirm(`Delete the account for ${user.name}?`)) {
        router.delete(`/users/${user.id}`);
    }
}
</script>

<template>
    <Head title="Users" />
    <AppLayout>
        <div class="container-fluid users-page py-4">
            <header class="users-page-header">
                <div>
                    <span class="users-eyebrow"><ShieldCheck :size="15" aria-hidden="true" /> Access control</span>
                    <h1>Users</h1>
                    <p>Manage staff accounts, roles, and access to your store.</p>
                </div>
                <button type="button" class="btn btn-primary users-add-button" @click="startCreate">
                    <UserRound :size="17" aria-hidden="true" />
                    <span>Add user</span>
                </button>
            </header>

            <section class="row g-3 users-overview mb-4" aria-label="User account summary">
                <div class="col-sm-6 col-xl-4">
                    <article class="user-stat-card">
                        <span class="user-stat-icon"><UserRound :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Total accounts</span>
                            <strong>{{ userOverview.total }}</strong>
                            <small>Staff accounts in your store</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-4">
                    <article class="user-stat-card">
                        <span class="user-stat-icon is-active"><CircleCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Active accounts</span>
                            <strong>{{ userOverview.active }}</strong>
                            <small>Can sign in and use assigned access</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-4">
                    <article class="user-stat-card">
                        <span class="user-stat-icon is-inactive"><CircleX :size="18" aria-hidden="true" /></span>
                        <div>
                            <span>Inactive accounts</span>
                            <strong>{{ userOverview.inactive }}</strong>
                            <small>Currently disabled accounts</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="users-table-panel" aria-labelledby="users-table-heading">
                <div class="users-panel-heading">
                    <div>
                        <h2 id="users-table-heading">Staff accounts</h2>
                        <p>Search accounts or narrow the list by role and status.</p>
                    </div>
                    <span class="users-result-count">
                        {{ visibleUsers.length }} of {{ userOverview.total }} {{ userOverview.total === 1 ? 'account' : 'accounts' }}
                    </span>
                </div>

                <div class="users-toolbar">
                    <label class="user-search-field">
                        <Search :size="17" aria-hidden="true" />
                        <span class="visually-hidden">Search users</span>
                        <input v-model="searchTerm" type="search" placeholder="Search name, email, or role..." />
                        <button v-if="searchTerm" type="button" aria-label="Clear user search" @click="searchTerm = ''">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </label>
                    <label class="user-filter-field">
                        <span>Role</span>
                        <select v-model="roleFilter" aria-label="Filter by role">
                            <option value="">All roles</option>
                            <option v-for="role in availableUserRoles" :key="role" :value="role">{{ role }}</option>
                        </select>
                    </label>
                    <label class="user-filter-field">
                        <span>Status</span>
                        <select v-model="statusFilter" aria-label="Filter by status">
                            <option value="all">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                    <button v-if="hasUserFilters" type="button" class="user-clear-filters" @click="clearUserFilters">Clear filters</button>
                </div>

                <div class="table-responsive users-table-wrap">
                    <table class="users-table mb-0 table align-middle">
                        <thead>
                            <tr>
                                <th scope="col" class="user-row-number">#</th>
                                <th scope="col">User</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(user, index) in visibleUsers" :key="user.id">
                                <td class="user-row-number">{{ index + 1 }}</td>
                                <td>
                                    <div class="user-identity">
                                        <span class="user-avatar" aria-hidden="true">{{ userInitials(user.name) }}</span>
                                        <span class="user-identity-copy">
                                            <strong>
                                                {{ user.name }}
                                                <span v-if="user.id === currentUserId" class="user-self-badge">You</span>
                                            </strong>
                                            <small>{{ user.email }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div v-if="user.roles.length" class="user-role-list">
                                        <span v-for="role in user.roles" :key="role" class="user-role-badge">{{ role }}</span>
                                    </div>
                                    <span v-else class="user-no-role">No role assigned</span>
                                </td>
                                <td>
                                    <span class="user-status" :class="user.is_active ? 'is-active' : 'is-inactive'">
                                        <span aria-hidden="true" />
                                        {{ user.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-nowrap text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-2" @click="startEdit(user)">Edit</button>
                                    <button
                                        v-if="user.id !== currentUserId"
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        @click="remove(user)"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="visibleUsers.length === 0">
                                <td colspan="5" class="user-table-empty">
                                    <strong>{{ props.users.length === 0 ? 'No staff accounts yet' : 'No matching accounts' }}</strong>
                                    <span>
                                        {{
                                            props.users.length === 0
                                                ? 'Add a user to grant staff members access to the store.'
                                                : 'Try a different search or adjust the selected filters.'
                                        }}
                                    </span>
                                    <button
                                        v-if="props.users.length > 0 && hasUserFilters"
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary mt-2"
                                        @click="clearUserFilters"
                                    >
                                        Clear filters
                                    </button>
                                    <button
                                        v-else-if="props.users.length === 0"
                                        type="button"
                                        class="btn btn-sm btn-primary mt-2"
                                        @click="startCreate"
                                    >
                                        Add user
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <StaticModal v-model="modalOpen" :title="editingUser ? 'Edit user' : 'Create user'" size="md">
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label class="form-label" for="user-name">Name</label>
                        <input id="user-name" v-model="form.name" class="form-control" :class="errorClass(form.errors, 'name')" />
                        <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-email">Email</label>
                        <input id="user-email" v-model="form.email" type="email" class="form-control" :class="errorClass(form.errors, 'email')" />
                        <div v-if="form.errors.email" class="invalid-feedback">{{ form.errors.email }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-password">Password</label>
                        <input
                            id="user-password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            class="form-control"
                            :class="errorClass(form.errors, 'password')"
                        />
                        <div v-if="form.errors.password" class="invalid-feedback">{{ form.errors.password }}</div>
                        <div v-else-if="editingUser" class="form-text">Leave blank to keep the current password.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-password-confirmation">Confirm password</label>
                        <input
                            id="user-password-confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="form-control"
                            :class="errorClass(form.errors, 'password_confirmation') || errorClass(form.errors, 'password')"
                        />
                        <div v-if="form.errors.password_confirmation" class="invalid-feedback">{{ form.errors.password_confirmation }}</div>
                        <div v-else-if="form.errors.password" class="invalid-feedback">{{ form.errors.password }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-role">Role</label>
                        <select
                            id="user-role"
                            v-model="form.role"
                            class="form-select"
                            :class="errorClass(form.errors, 'role')"
                            :disabled="editingUser?.id === currentUserId"
                        >
                            <option value="">Select a role</option>
                            <option v-for="role in props.roles" :key="role.id" :value="role.name">{{ role.name }}</option>
                        </select>
                        <div v-if="form.errors.role" class="invalid-feedback">{{ form.errors.role }}</div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input
                            id="user-active"
                            v-model="form.is_active"
                            class="form-check-input"
                            type="checkbox"
                            :disabled="editingUser?.id === currentUserId"
                        />
                        <label class="form-check-label" for="user-active">Account active</label>
                        <div v-if="form.errors.is_active" class="text-danger small">{{ form.errors.is_active }}</div>
                    </div>
                    <div class="d-flex justify-content-end mt-4 gap-2">
                        <button type="button" class="btn btn-light" @click="modalOpen = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing || props.roles.length === 0">
                            {{ form.processing ? 'Saving…' : 'Save user' }}
                        </button>
                    </div>
                    <div v-if="props.roles.length === 0" class="text-danger small mt-2">No roles are available for assignment.</div>
                </form>
            </StaticModal>
        </div>
    </AppLayout>
</template>

<style scoped>
.users-page {
    --users-accent: #78283d;
    --users-ink: #38252c;
    --users-muted: #817873;
    --users-border: #ece5df;
}

.users-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.users-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--users-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.users-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--users-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.users-page-header p {
    margin: 0.45rem 0 0;
    color: var(--users-muted);
    font-size: 0.88rem;
}

.users-add-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    border-color: var(--users-accent);
    border-radius: 0.75rem;
    background: var(--users-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.users-add-button:hover,
.users-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.user-stat-card {
    display: flex;
    min-height: 7.1rem;
    align-items: flex-start;
    gap: 0.9rem;
    padding: 1.1rem;
    border: 1px solid var(--users-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.04);
}

.user-stat-icon {
    display: grid;
    width: 2.5rem;
    height: 2.5rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--users-accent);
    background: #f7edf0;
}

.user-stat-icon.is-active {
    color: #198754;
    background: #eaf6ef;
}

.user-stat-icon.is-inactive {
    color: #6c757d;
    background: #f0f1f2;
}

.user-stat-card > div {
    display: grid;
    gap: 0.14rem;
}

.user-stat-card > div > span {
    color: var(--users-muted);
    font-size: 0.72rem;
    font-weight: 650;
}

.user-stat-card strong {
    color: var(--users-ink);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
}

.user-stat-card small {
    margin-top: 0.15rem;
    color: var(--users-muted);
    font-size: 0.7rem;
}

.users-table-panel {
    overflow: hidden;
    border: 1px solid var(--users-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.users-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.users-panel-heading h2 {
    margin: 0;
    color: var(--users-ink);
    font-size: 1rem;
    font-weight: 750;
}

.users-panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--users-muted);
    font-size: 0.76rem;
}

.users-result-count {
    flex: 0 0 auto;
    padding: 0.4rem 0.7rem;
    border: 1px solid var(--users-border);
    border-radius: 999px;
    color: var(--users-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.users-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.7rem;
    padding: 0 1.25rem 1rem;
}

.user-search-field {
    display: flex;
    min-width: min(100%, 16rem);
    flex: 1 1 18rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0 0.75rem;
    border: 1px solid var(--users-border);
    border-radius: 0.7rem;
    color: #958b85;
    background: #fff;
}

.user-search-field:focus-within,
.user-filter-field:focus-within {
    border-color: #b77c8b;
    box-shadow: 0 0 0 0.18rem rgba(120, 40, 61, 0.1);
}

.user-search-field input {
    width: 100%;
    min-width: 0;
    height: 2.55rem;
    padding: 0;
    border: 0;
    outline: 0;
    color: var(--users-ink);
    background: transparent;
    font-size: 0.78rem;
}

.user-search-field input::placeholder {
    color: #a59c96;
}

.user-search-field button {
    display: grid;
    width: 1.7rem;
    height: 1.7rem;
    flex: 0 0 auto;
    place-items: center;
    border: 0;
    border-radius: 50%;
    color: var(--users-muted);
    background: #f6f2ef;
}

.user-filter-field {
    display: flex;
    min-width: 8.5rem;
    align-items: center;
    gap: 0.45rem;
    padding: 0 0.65rem;
    border: 1px solid var(--users-border);
    border-radius: 0.7rem;
    background: #fff;
}

.user-filter-field span {
    color: var(--users-muted);
    font-size: 0.7rem;
    font-weight: 650;
}

.user-filter-field select {
    min-width: 5.2rem;
    height: 2.55rem;
    padding: 0 1.2rem 0 0;
    border: 0;
    outline: 0;
    color: var(--users-ink);
    background-color: transparent;
    font-size: 0.75rem;
}

.user-clear-filters {
    padding: 0.45rem 0.25rem;
    border: 0;
    color: var(--users-accent);
    background: transparent;
    font-size: 0.74rem;
    font-weight: 700;
}

.users-table-wrap {
    border-top: 1px solid var(--users-border);
}

.users-table {
    min-width: 44rem;
}

.users-table thead th {
    padding: 0.8rem 1rem;
    border-bottom: 1px solid var(--users-border);
    color: var(--users-muted);
    background: #fcfaf9;
    font-size: 0.66rem;
    font-weight: 750;
    letter-spacing: 0.055em;
    text-transform: uppercase;
    white-space: nowrap;
}

.users-table tbody td {
    padding: 0.9rem 1rem;
    border-bottom-color: #f0ebe7;
    color: var(--users-ink);
    font-size: 0.78rem;
}

.users-table tbody tr:last-child td {
    border-bottom: 0;
}

.users-table .user-row-number {
    width: 3.3rem;
    color: #a59c96;
    font-size: 0.7rem;
    text-align: center;
}

.user-identity {
    display: flex;
    min-width: 13rem;
    align-items: center;
    gap: 0.7rem;
}

.user-avatar {
    display: grid;
    width: 2.45rem;
    height: 2.45rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--users-accent);
    background: #f7edf0;
    font-size: 0.7rem;
    font-weight: 800;
}

.user-identity-copy {
    display: grid;
    min-width: 0;
    gap: 0.15rem;
}

.user-identity-copy strong {
    overflow: hidden;
    color: var(--users-ink);
    font-size: 0.79rem;
    font-weight: 750;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-identity-copy small {
    overflow: hidden;
    color: var(--users-muted);
    font-size: 0.71rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-self-badge {
    display: inline-block;
    margin-left: 0.3rem;
    padding: 0.12rem 0.38rem;
    border-radius: 999px;
    color: var(--users-accent);
    background: #f7edf0;
    font-size: 0.58rem;
    font-weight: 750;
    vertical-align: 0.08rem;
}

.user-role-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
}

.user-role-badge {
    padding: 0.28rem 0.55rem;
    border: 1px solid #eee7e2;
    border-radius: 999px;
    color: #61504a;
    background: #faf7f5;
    font-size: 0.66rem;
    font-weight: 700;
    white-space: nowrap;
}

.user-no-role {
    color: #a59c96;
    font-size: 0.72rem;
}

.user-status {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.3rem 0.58rem;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 700;
    white-space: nowrap;
}

.user-status > span {
    width: 0.4rem;
    height: 0.4rem;
    border-radius: 50%;
    background: currentColor;
}

.user-status.is-active {
    color: #18764a;
    background: #eaf6ef;
}

.user-status.is-inactive {
    color: #6d747a;
    background: #f0f1f2;
}

.users-table .user-table-empty {
    padding: 3.2rem 1rem;
    color: var(--users-muted);
    text-align: center;
}

.user-table-empty strong,
.user-table-empty span {
    display: block;
}

.user-table-empty strong {
    margin-bottom: 0.35rem;
    color: var(--users-ink);
    font-size: 0.9rem;
}

.user-table-empty span {
    font-size: 0.76rem;
}

:global(.dark) .users-page {
    --users-ink: #f3e9e5;
    --users-muted: #b8aaa4;
    --users-border: #46373b;
}

:global(.dark) .user-stat-card,
:global(.dark) .users-table-panel {
    background: #241e20;
}

:global(.dark) .users-result-count,
:global(.dark) .users-table thead th {
    background: #2b2326;
}

:global(.dark) .user-search-field,
:global(.dark) .user-filter-field {
    border-color: var(--users-border);
    background: #241e20;
}

:global(.dark) .user-search-field input,
:global(.dark) .user-filter-field select {
    color: var(--users-ink);
}

:global(.dark) .user-role-badge {
    border-color: var(--users-border);
    color: #e0d2cc;
    background: #30272a;
}

@media (max-width: 575.98px) {
    .users-page-header {
        align-items: flex-start;
    }

    .users-page-header p {
        max-width: 16rem;
    }

    .users-add-button {
        min-height: 2.55rem;
        padding: 0.55rem 0.7rem;
    }

    .users-add-button span {
        display: none;
    }

    .users-panel-heading {
        align-items: flex-start;
        padding: 1rem;
    }

    .users-result-count {
        padding: 0.35rem 0.5rem;
    }

    .users-toolbar {
        padding: 0 1rem 1rem;
    }
}
</style>
