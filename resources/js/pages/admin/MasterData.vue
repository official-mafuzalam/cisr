<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

type Resource = 'departments' | 'categories' | 'locations';

interface NamedOption {
    id: number;
    name: string;
}

interface MasterRecord {
    id: number;
    name: string;
    is_active: boolean;
    code?: string;
    email?: string | null;
    description?: string | null;
    categories_count?: number;
    users_count?: number;
    requests_count?: number;
    department_id?: number;
    department?: NamedOption | null;
    type?: string;
    default_priority?: string;
    sla_hours?: number;
    parent_id?: number | null;
    parent?: NamedOption | null;
}

interface PageData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
}

interface MasterDataForm {
    [key: string]: string | number | null;
    name: string;
    code: string;
    email: string;
    description: string;
    department_id: number | null;
    type: string;
    default_priority: string;
    sla_hours: number;
    parent_id: number | null;
}

const props = defineProps<{
    resource: Resource;
    records: PageData<MasterRecord>;
    options: { departments: NamedOption[]; locations: NamedOption[] };
    status: string | null;
    warning: string | null;
}>();

const page = usePage<SharedData>();
const resourceNames: Record<Resource, string> = {
    departments: 'Departments',
    categories: 'Categories',
    locations: 'Locations',
};
const singularResourceNames: Record<Resource, string> = {
    departments: 'department',
    categories: 'category',
    locations: 'location',
};
const resourceDescriptions: Record<Resource, string> = {
    departments: 'Manage the teams that receive and process requests.',
    categories: 'Set request routing, supported request types, priorities, and service deadlines.',
    locations: 'Manage campus locations and their optional parent locations.',
};
const routeMap = {
    departments: {
        index: () => route('admin.departments.index'),
        store: () => route('admin.departments.store'),
        update: (id: number) => route('admin.departments.update', { department: id }),
        toggle: (id: number) => route('admin.departments.toggle-active', { department: id }),
    },
    categories: {
        index: () => route('admin.categories.index'),
        store: () => route('admin.categories.store'),
        update: (id: number) => route('admin.categories.update', { category: id }),
        toggle: (id: number) => route('admin.categories.toggle-active', { category: id }),
    },
    locations: {
        index: () => route('admin.locations.index'),
        store: () => route('admin.locations.store'),
        update: (id: number) => route('admin.locations.update', { location: id }),
        toggle: (id: number) => route('admin.locations.toggle-active', { location: id }),
    },
};

const createFormData = (): MasterDataForm => ({
    name: '',
    code: '',
    email: '',
    description: '',
    department_id: null,
    type: props.resource === 'locations' ? 'building' : 'both',
    default_priority: 'medium',
    sla_hours: 24,
    parent_id: null,
});

const createForm = useForm(createFormData());
const editForm = useForm(createFormData());
const editingRecord = ref<MasterRecord | null>(null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Master data', href: route('admin.departments.index') },
];

const createRecord = () => {
    createForm.post(routeMap[props.resource].store(), {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
};

const editRecord = (record: MasterRecord) => {
    editingRecord.value = record;
    editForm.name = record.name;
    editForm.code = record.code ?? '';
    editForm.email = record.email ?? '';
    editForm.description = record.description ?? '';
    editForm.department_id = record.department_id ?? null;
    editForm.type = record.type ?? (props.resource === 'locations' ? 'building' : 'both');
    editForm.default_priority = record.default_priority ?? 'medium';
    editForm.sla_hours = record.sla_hours ?? 24;
    editForm.parent_id = record.parent_id ?? null;
    editForm.clearErrors();
};

const updateRecord = () => {
    if (!editingRecord.value) return;

    editForm.put(routeMap[props.resource].update(editingRecord.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingRecord.value = null;
        },
    });
};

const toggleActive = (record: MasterRecord) => {
    router.post(routeMap[props.resource].toggle(record.id), {}, { preserveScroll: true });
};

const goToPage = (pageNumber: number) => {
    router.get(routeMap[props.resource].index(), { page: pageNumber }, { preserveState: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="resourceNames[resource]" />

        <main class="page-shell">
            <PageHeading eyebrow="Administration" :title="resourceNames[resource]" :description="resourceDescriptions[resource]" />

            <nav class="flex flex-wrap gap-2 border-b pb-3" aria-label="Master data sections">
                <Link
                    :href="route('admin.departments.index')"
                    class="rounded-xl px-3 py-2 text-sm font-medium"
                    :class="resource === 'departments' ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                >
                    Departments
                </Link>
                <Link
                    :href="route('admin.categories.index')"
                    class="rounded-xl px-3 py-2 text-sm font-medium"
                    :class="resource === 'categories' ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                >
                    Categories
                </Link>
                <Link
                    :href="route('admin.locations.index')"
                    class="rounded-xl px-3 py-2 text-sm font-medium"
                    :class="resource === 'locations' ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                >
                    Locations
                </Link>
            </nav>

            <p v-if="status" class="page-card border-emerald-600/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">{{ status }}</p>
            <p v-if="warning" class="rounded-xl border border-amber-600/30 bg-amber-600/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-200">
                {{ warning }}
            </p>
            <p v-if="page.props.errors?.master_data" class="rounded-md border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm">
                {{ page.props.errors.master_data }}
            </p>

            <section class="page-card p-5 md:p-6">
                <h2 class="mb-4 text-lg font-medium">Add {{ singularResourceNames[resource] }}</h2>
                <form class="grid gap-4 md:grid-cols-2" @submit.prevent="createRecord">
                    <label class="grid gap-1 text-sm">
                        Name
                        <input v-model="createForm.name" required maxlength="100" class="h-10 rounded-md border border-input bg-background px-3" />
                        <span v-if="createForm.errors.name" class="text-destructive">{{ createForm.errors.name }}</span>
                    </label>

                    <template v-if="resource === 'departments'">
                        <label class="grid gap-1 text-sm">
                            Code
                            <input
                                v-model="createForm.code"
                                required
                                maxlength="10"
                                class="h-10 rounded-md border border-input bg-background px-3 uppercase"
                            />
                            <span v-if="createForm.errors.code" class="text-destructive">{{ createForm.errors.code }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Contact email (optional)
                            <input
                                v-model="createForm.email"
                                type="email"
                                maxlength="150"
                                class="h-10 rounded-md border border-input bg-background px-3"
                            />
                            <span v-if="createForm.errors.email" class="text-destructive">{{ createForm.errors.email }}</span>
                        </label>
                        <label class="grid gap-1 text-sm md:col-span-2">
                            Description (optional)
                            <textarea
                                v-model="createForm.description"
                                maxlength="2000"
                                rows="3"
                                class="rounded-md border border-input bg-background px-3 py-2"
                            />
                            <span v-if="createForm.errors.description" class="text-destructive">{{ createForm.errors.description }}</span>
                        </label>
                    </template>

                    <template v-else-if="resource === 'categories'">
                        <label class="grid gap-1 text-sm">
                            Department
                            <select v-model="createForm.department_id" required class="h-10 rounded-md border border-input bg-background px-3">
                                <option :value="null" disabled>Select department</option>
                                <option v-for="department in options.departments" :key="department.id" :value="department.id">
                                    {{ department.name }}
                                </option>
                            </select>
                            <span v-if="createForm.errors.department_id" class="text-destructive">{{ createForm.errors.department_id }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Request type
                            <select v-model="createForm.type" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="issue">Issue</option>
                                <option value="service">Service request</option>
                                <option value="both">Both</option>
                            </select>
                            <span v-if="createForm.errors.type" class="text-destructive">{{ createForm.errors.type }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Default priority
                            <select v-model="createForm.default_priority" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                            <span v-if="createForm.errors.default_priority" class="text-destructive">{{ createForm.errors.default_priority }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            SLA hours
                            <input
                                v-model.number="createForm.sla_hours"
                                required
                                type="number"
                                min="1"
                                max="65535"
                                class="h-10 rounded-md border border-input bg-background px-3"
                            />
                            <span v-if="createForm.errors.sla_hours" class="text-destructive">{{ createForm.errors.sla_hours }}</span>
                        </label>
                    </template>

                    <template v-else>
                        <label class="grid gap-1 text-sm">
                            Location type
                            <select v-model="createForm.type" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="building">Building</option>
                                <option value="hostel">Hostel</option>
                                <option value="ground">Ground</option>
                                <option value="other">Other</option>
                            </select>
                            <span v-if="createForm.errors.type" class="text-destructive">{{ createForm.errors.type }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Parent location (optional)
                            <select v-model="createForm.parent_id" class="h-10 rounded-md border border-input bg-background px-3">
                                <option :value="null">None</option>
                                <option v-for="location in options.locations" :key="location.id" :value="location.id">{{ location.name }}</option>
                            </select>
                            <span v-if="createForm.errors.parent_id" class="text-destructive">{{ createForm.errors.parent_id }}</span>
                        </label>
                    </template>

                    <div class="md:col-span-2">
                        <button
                            :disabled="createForm.processing"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            {{ createForm.processing ? 'Saving…' : 'Add' }}
                        </button>
                    </div>
                </form>
            </section>

            <section v-if="editingRecord" class="page-card p-5 md:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-medium">Edit {{ editingRecord.name }}</h2>
                    <button class="text-sm underline" @click="editingRecord = null">Cancel</button>
                </div>
                <form class="grid gap-4 md:grid-cols-2" @submit.prevent="updateRecord">
                    <label class="grid gap-1 text-sm">
                        Name
                        <input v-model="editForm.name" required maxlength="100" class="h-10 rounded-md border border-input bg-background px-3" />
                        <span v-if="editForm.errors.name" class="text-destructive">{{ editForm.errors.name }}</span>
                    </label>

                    <template v-if="resource === 'departments'">
                        <label class="grid gap-1 text-sm">
                            Code
                            <input
                                v-model="editForm.code"
                                required
                                maxlength="10"
                                class="h-10 rounded-md border border-input bg-background px-3 uppercase"
                            />
                            <span v-if="editForm.errors.code" class="text-destructive">{{ editForm.errors.code }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Contact email (optional)
                            <input
                                v-model="editForm.email"
                                type="email"
                                maxlength="150"
                                class="h-10 rounded-md border border-input bg-background px-3"
                            />
                            <span v-if="editForm.errors.email" class="text-destructive">{{ editForm.errors.email }}</span>
                        </label>
                        <label class="grid gap-1 text-sm md:col-span-2">
                            Description (optional)
                            <textarea
                                v-model="editForm.description"
                                maxlength="2000"
                                rows="3"
                                class="rounded-md border border-input bg-background px-3 py-2"
                            />
                            <span v-if="editForm.errors.description" class="text-destructive">{{ editForm.errors.description }}</span>
                        </label>
                    </template>

                    <template v-else-if="resource === 'categories'">
                        <label class="grid gap-1 text-sm">
                            Department
                            <select v-model="editForm.department_id" required class="h-10 rounded-md border border-input bg-background px-3">
                                <option :value="null" disabled>Select department</option>
                                <option v-for="department in options.departments" :key="department.id" :value="department.id">
                                    {{ department.name }}
                                </option>
                            </select>
                            <span v-if="editForm.errors.department_id" class="text-destructive">{{ editForm.errors.department_id }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Request type
                            <select v-model="editForm.type" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="issue">Issue</option>
                                <option value="service">Service request</option>
                                <option value="both">Both</option>
                            </select>
                            <span v-if="editForm.errors.type" class="text-destructive">{{ editForm.errors.type }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Default priority
                            <select v-model="editForm.default_priority" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                            <span v-if="editForm.errors.default_priority" class="text-destructive">{{ editForm.errors.default_priority }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            SLA hours
                            <input
                                v-model.number="editForm.sla_hours"
                                required
                                type="number"
                                min="1"
                                max="65535"
                                class="h-10 rounded-md border border-input bg-background px-3"
                            />
                            <span v-if="editForm.errors.sla_hours" class="text-destructive">{{ editForm.errors.sla_hours }}</span>
                        </label>
                    </template>

                    <template v-else>
                        <label class="grid gap-1 text-sm">
                            Location type
                            <select v-model="editForm.type" class="h-10 rounded-md border border-input bg-background px-3">
                                <option value="building">Building</option>
                                <option value="hostel">Hostel</option>
                                <option value="ground">Ground</option>
                                <option value="other">Other</option>
                            </select>
                            <span v-if="editForm.errors.type" class="text-destructive">{{ editForm.errors.type }}</span>
                        </label>
                        <label class="grid gap-1 text-sm">
                            Parent location (optional)
                            <select v-model="editForm.parent_id" class="h-10 rounded-md border border-input bg-background px-3">
                                <option :value="null">None</option>
                                <option v-for="location in options.locations" :key="location.id" :value="location.id">{{ location.name }}</option>
                            </select>
                            <span v-if="editForm.errors.parent_id" class="text-destructive">{{ editForm.errors.parent_id }}</span>
                        </label>
                    </template>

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
                <h2 class="text-lg font-medium">
                    {{ resourceNames[resource] }} <span class="text-sm text-muted-foreground">({{ records.total }})</span>
                </h2>
                <div class="page-table-wrap">
                    <table class="page-table min-w-[760px]">
                        <thead class="bg-muted/50 text-muted-foreground">
                            <tr v-if="resource === 'departments'">
                                <th class="px-4 py-3 font-medium">Department</th>
                                <th class="px-4 py-3 font-medium">Contact</th>
                                <th class="px-4 py-3 font-medium">Linked data</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Actions</th>
                            </tr>
                            <tr v-else-if="resource === 'categories'">
                                <th class="px-4 py-3 font-medium">Category</th>
                                <th class="px-4 py-3 font-medium">Department</th>
                                <th class="px-4 py-3 font-medium">Rules</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Actions</th>
                            </tr>
                            <tr v-else>
                                <th class="px-4 py-3 font-medium">Location</th>
                                <th class="px-4 py-3 font-medium">Type</th>
                                <th class="px-4 py-3 font-medium">Parent</th>
                                <th class="px-4 py-3 font-medium">Requests</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="record in records.data" :key="record.id">
                                <template v-if="resource === 'departments'">
                                    <td class="px-4 py-3">
                                        <div class="font-medium">{{ record.name }}</div>
                                        <div class="text-xs text-muted-foreground">Code: {{ record.code }}</div>
                                        <div v-if="record.description" class="max-w-sm truncate text-xs text-muted-foreground">
                                            {{ record.description }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">{{ record.email ?? '—' }}</td>
                                    <td class="px-4 py-3 text-xs">
                                        {{ record.categories_count }} categories · {{ record.users_count }} users ·
                                        {{ record.requests_count }} requests
                                    </td>
                                </template>
                                <template v-else-if="resource === 'categories'">
                                    <td class="px-4 py-3">
                                        <div class="font-medium">{{ record.name }}</div>
                                        <div class="text-xs text-muted-foreground">{{ record.requests_count }} requests</div>
                                    </td>
                                    <td class="px-4 py-3">{{ record.department?.name ?? '—' }}</td>
                                    <td class="px-4 py-3 capitalize">
                                        {{ record.type?.replaceAll('_', ' ') }} · {{ record.default_priority }} · {{ record.sla_hours }}h
                                    </td>
                                </template>
                                <template v-else>
                                    <td class="px-4 py-3 font-medium">{{ record.name }}</td>
                                    <td class="px-4 py-3 capitalize">{{ record.type }}</td>
                                    <td class="px-4 py-3">{{ record.parent?.name ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ record.requests_count }}</td>
                                </template>
                                <td class="px-4 py-3">{{ record.is_active ? 'Active' : 'Inactive' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-3">
                                        <button class="text-primary underline-offset-4 hover:underline" @click="editRecord(record)">Edit</button>
                                        <button class="underline-offset-4 hover:underline" @click="toggleActive(record)">
                                            {{ record.is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="records.data.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">
                                    No {{ resourceNames[resource].toLowerCase() }} found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav v-if="records.last_page > 1" class="page-pagination justify-between text-sm" aria-label="Master data pagination">
                    <button
                        :disabled="records.current_page <= 1"
                        class="rounded-md border px-3 py-2 disabled:opacity-50"
                        @click="goToPage(records.current_page - 1)"
                    >
                        Previous
                    </button>
                    <span>Page {{ records.current_page }} of {{ records.last_page }}</span>
                    <button
                        :disabled="records.current_page >= records.last_page"
                        class="rounded-md border px-3 py-2 disabled:opacity-50"
                        @click="goToPage(records.current_page + 1)"
                    >
                        Next
                    </button>
                </nav>
            </section>
        </main>
    </AppLayout>
</template>
