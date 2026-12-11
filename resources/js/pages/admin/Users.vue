<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, SharedData, User } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Department {
    id: number;
    name: string;
}

interface ManagedUser extends User {
    department: Department | null;
}

interface PageData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    users: PageData<ManagedUser>;
    departments: Department[];
    filters: { q: string };
    status: string | null;
    warning: string | null;
}>();

const page = usePage<SharedData>();
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'User management', href: '/admin/users' },
];

const createForm = useForm({
    name: '',
    email: '',
    role: 'handler',
    requester_type: 'student',
    university_id: '',
    phone: '',
    department_id: null as number | null,
    password: '',
    password_confirmation: '',
});

const editForm = useForm({
    name: '',
    email: '',
    role: 'requester',
    requester_type: 'student',
    university_id: '',
    phone: '',
    department_id: null as number | null,
});

const editingUser = ref<ManagedUser | null>(null);
const search = useForm({ q: props.filters.q });

const createUser = () => {
    createForm.post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
};

const editUser = (user: ManagedUser) => {
    editingUser.value = user;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.role = user.role;
    editForm.requester_type = user.requester_type ?? 'student';
    editForm.university_id = user.university_id ?? '';
    editForm.phone = user.phone ?? '';
    editForm.department_id = user.department_id;
    editForm.clearErrors();
};

const updateUser = () => {
    if (!editingUser.value) return;

    editForm.put(route('admin.users.update', { user: editingUser.value.id }), {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
};

const toggleActive = (user: ManagedUser) => {
    router.post(route('admin.users.toggle-active', { user: user.id }), {}, { preserveScroll: true });
};

const applySearch = () => {
    router.get(route('admin.users.index'), { q: search.q || undefined }, { preserveState: true, replace: true });
};

const goToPage = (pageNumber: number) => {
    router.get(route('admin.users.index'), { q: search.q || undefined, page: pageNumber }, { preserveState: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="User management" />

        <main class="page-shell">
            <PageHeading
                eyebrow="Administration"
                title="User management"
                description="Create university accounts, assign roles and departments, and manage access."
            />

            <p
                v-if="status"
                class="rounded-xl border border-emerald-600/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
            >
                {{ status }}
            </p>
            <p v-if="warning" class="rounded-xl border border-amber-600/30 bg-amber-600/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-200">
                {{ warning }}
            </p>
            <p v-if="page.props.errors?.account" class="rounded-md border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm">
                {{ page.props.errors.account }}
            </p>

            <section class="page-card p-5 md:p-6">
                <h2 class="mb-1 text-lg font-medium">Create an account</h2>
                <p class="mb-4 text-sm text-muted-foreground">
                    After email delivery is configured, the user will receive password setup and verification links.
                </p>

                <form class="grid gap-4 md:grid-cols-2" @submit.prevent="createUser">
                    <label class="grid gap-1 text-sm">
                        Name
                        <input v-model="createForm.name" required maxlength="100" class="h-10 rounded-md border border-input bg-background px-3" />
                        <span v-if="createForm.errors.name" class="text-destructive">{{ createForm.errors.name }}</span>
                    </label>
                    <label class="grid gap-1 text-sm">
                        Email
                        <input
                            v-model="createForm.email"
                            required
                            type="email"
                            maxlength="150"
                            class="h-10 rounded-md border border-input bg-background px-3"
                        />
                        <span v-if="createForm.errors.email" class="text-destructive">{{ createForm.errors.email }}</span>
                    </label>
                    <label class="grid gap-1 text-sm">
                        Role
                        <select v-model="createForm.role" class="h-10 rounded-md border border-input bg-background px-3">
                            <option value="requester">Requester</option>
                            <option value="handler">Handler</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="admin">Administrator</option>
                        </select>
                        <span v-if="createForm.errors.role" class="text-destructive">{{ createForm.errors.role }}</span>
                    </label>
                    <label v-if="createForm.role === 'handler' || createForm.role === 'supervisor'" class="grid gap-1 text-sm">
                        Department
                        <select v-model="createForm.department_id" required class="h-10 rounded-md border border-input bg-background px-3">
                            <option :value="null" disabled>Select department</option>
                            <option v-for="department in departments" :key="department.id" :value="department.id">{{ department.name }}</option>
                        </select>
                        <span v-if="createForm.errors.department_id" class="text-destructive">{{ createForm.errors.department_id }}</span>
                    </label>
                    <template v-if="createForm.role === 'requester'">
                        <label class="grid gap-1 text-sm">
                            Requester type
                            <select v-model="createForm.requester_type" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="staff">Staff</option>
                            </select>
                            <span v-if="createForm.errors.requester_type" class="text-destructive">{{ createForm.errors.requester_type }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            University ID
                            <input
                                v-model="createForm.university_id"
                                required
                                maxlength="30"
                                class="h-10 rounded-md border border-input bg-background px-3"
                            />
                            <span v-if="createForm.errors.university_id" class="text-destructive">{{ createForm.errors.university_id }}</span>
                        </label>
                    </template>
                    <label class="grid gap-1 text-sm">
                        Password (optional)
                        <input
                            v-model="createForm.password"
                            type="password"
                            autocomplete="new-password"
                            class="h-10 rounded-md border border-input bg-background px-3"
                        />
                        <span class="text-xs text-muted-foreground">Leave blank to email a password setup link instead.</span>
                        <span v-if="createForm.errors.password" class="text-destructive">{{ createForm.errors.password }}</span>
                    </label>
                    <label class="grid gap-1 text-sm">
                        Confirm password
                        <input
                            v-model="createForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            :required="createForm.password !== ''"
                            class="h-10 rounded-md border border-input bg-background px-3"
                        />
                    </label>
                    <label class="grid gap-1 text-sm">
                        Phone (optional)
                        <input v-model="createForm.phone" maxlength="20" class="h-10 rounded-md border border-input bg-background px-3" />
                        <span v-if="createForm.errors.phone" class="text-destructive">{{ createForm.errors.phone }}</span>
                    </label>
                    <div class="md:col-span-2">
                        <button
                            :disabled="createForm.processing"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            {{ createForm.processing ? 'Creating…' : 'Create account' }}
                        </button>
                    </div>
                </form>
            </section>

            <section v-if="editingUser" class="page-card p-5 md:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-medium">Edit {{ editingUser.name }}</h2>
                    <button class="text-sm underline" @click="editingUser = null">Cancel</button>
                </div>
                <form class="grid gap-4 md:grid-cols-2" @submit.prevent="updateUser">
                    <label class="grid gap-1 text-sm">
                        Name
                        <input v-model="editForm.name" required maxlength="100" class="h-10 rounded-md border border-input bg-background px-3" />
                        <span v-if="editForm.errors.name" class="text-destructive">{{ editForm.errors.name }}</span>
                    </label>
                    <label class="grid gap-1 text-sm">
                        Email
                        <input
                            v-model="editForm.email"
                            required
                            type="email"
                            maxlength="150"
                            class="h-10 rounded-md border border-input bg-background px-3"
                        />
                        <span v-if="editForm.errors.email" class="text-destructive">{{ editForm.errors.email }}</span>
                    </label>
                    <label class="grid gap-1 text-sm">
                        Role
                        <select v-model="editForm.role" class="h-10 rounded-md border border-input bg-background px-3">
                            <option value="requester">Requester</option>
                            <option value="handler">Handler</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="admin">Administrator</option>
                        </select>
                        <span v-if="editForm.errors.role" class="text-destructive">{{ editForm.errors.role }}</span>
                    </label>
                    <label v-if="editForm.role === 'handler' || editForm.role === 'supervisor'" class="grid gap-1 text-sm">
                        Department
                        <select v-model="editForm.department_id" required class="h-10 rounded-md border border-input bg-background px-3">
                            <option :value="null" disabled>Select department</option>
                            <option v-for="department in departments" :key="department.id" :value="department.id">{{ department.name }}</option>
                        </select>
                        <span v-if="editForm.errors.department_id" class="text-destructive">{{ editForm.errors.department_id }}</span>
                    </label>
                    <template v-if="editForm.role === 'requester'">
                        <label class="grid gap-1 text-sm">
                            Requester type
                            <select v-model="editForm.requester_type" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="staff">Staff</option>
                            </select>
                            <span v-if="editForm.errors.requester_type" class="text-destructive">{{ editForm.errors.requester_type }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            University ID
                            <input
                                v-model="editForm.university_id"
                                required
                                maxlength="30"
                                class="h-10 rounded-md border border-input bg-background px-3"
                            />
                            <span v-if="editForm.errors.university_id" class="text-destructive">{{ editForm.errors.university_id }}</span>
                        </label>
                    </template>
                    <label class="grid gap-1 text-sm">
                        Phone (optional)
                        <input v-model="editForm.phone" maxlength="20" class="h-10 rounded-md border border-input bg-background px-3" />
                        <span v-if="editForm.errors.phone" class="text-destructive">{{ editForm.errors.phone }}</span>
                    </label>
                    <div class="md:col-span-2">
                        <button
                            :disabled="editForm.processing"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            Save changes
                        </button>
                    </div>
                </form>
            </section>

            <section class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-medium">
                        Accounts <span class="text-sm text-muted-foreground">({{ users.total }})</span>
                    </h2>
                    <form class="flex gap-2" @submit.prevent="applySearch">
                        <input
                            v-model="search.q"
                            type="search"
                            maxlength="100"
                            placeholder="Search users"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                        <button class="h-10 rounded-md border px-4 text-sm">Search</button>
                    </form>
                </div>

                <div class="page-table-wrap">
                    <table class="page-table min-w-[820px]">
                        <thead class="bg-muted/50 text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">User</th>
                                <th class="px-4 py-3 font-medium">Role</th>
                                <th class="px-4 py-3 font-medium">Department</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="user in users.data" :key="user.id">
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ user.name }}</div>
                                    <div class="text-muted-foreground">{{ user.email }}</div>
                                    <div v-if="user.university_id" class="text-xs text-muted-foreground">{{ user.university_id }}</div>
                                </td>
                                <td class="px-4 py-3 capitalize">{{ user.role }}</td>
                                <td class="px-4 py-3">{{ user.department?.name ?? '—' }}</td>
                                <td class="px-4 py-3">{{ user.is_active ? 'Active' : 'Inactive' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-3">
                                        <button class="text-primary underline-offset-4 hover:underline" @click="editUser(user)">Edit</button>
                                        <button class="underline-offset-4 hover:underline" @click="toggleActive(user)">
                                            {{ user.is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="users.data.length === 0">
                                <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">No users found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav v-if="users.last_page > 1" class="page-pagination justify-between text-sm" aria-label="User pagination">
                    <button
                        :disabled="users.current_page <= 1"
                        class="rounded-md border px-3 py-2 disabled:opacity-50"
                        @click="goToPage(users.current_page - 1)"
                    >
                        Previous
                    </button>
                    <span>Page {{ users.current_page }} of {{ users.last_page }}</span>
                    <button
                        :disabled="users.current_page >= users.last_page"
                        class="rounded-md border px-3 py-2 disabled:opacity-50"
                        @click="goToPage(users.current_page + 1)"
                    >
                        Next
                    </button>
                </nav>
            </section>
        </main>
    </AppLayout>
</template>
