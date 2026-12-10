<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

interface PageData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

interface RequestRow {
    id: number;
    ticket_no: string;
    title: string;
    status: string;
    priority: string;
    created_at: string;
    due_at: string | null;
    resolved_at: string | null;
    department: string | null;
    handler: string | null;
}

interface ActivityRow {
    id: number;
    ticket_no: string;
    request_title: string;
    action: string;
    from_value: string | null;
    to_value: string | null;
    note: string | null;
    is_internal: boolean;
    created_at: string | null;
    user: string | null;
}

const props = defineProps<{
    summary: {
        total: number;
        byStatus: Record<string, number>;
        overdue: number;
        sla: { eligible: number; met: number; compliancePercent: number };
    };
    handlers: {
        id: number;
        name: string;
        assigned: number;
        open: number;
        overdue: number;
        slaEligible: number;
        slaMet: number;
        slaCompliancePercent: number;
    }[];
    requests: PageData<RequestRow>;
    activities: PageData<ActivityRow>;
    departments: { id: number; name: string }[];
    filters: { from: string | null; to: string | null; department_id: number | null };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'CISRS reports', href: '/admin/reports' },
];

const filterForm = useForm({
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    department_id: props.filters.department_id?.toString() ?? '',
});

const queryFilters = () => ({
    from: filterForm.from || undefined,
    to: filterForm.to || undefined,
    department_id: filterForm.department_id || undefined,
});

const applyFilters = () => {
    router.get(route('admin.reports.index'), queryFilters(), { preserveState: true, replace: true });
};

const statusLabel = (value: string) => value.replaceAll('_', ' ');
const readableDate = (value: string | null) => (value ? new Date(value).toLocaleString() : '—');
const pageLabel = (label: string) => label.replace('&laquo;', '‹').replace('&raquo;', '›');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="CISRS reports" />

        <main class="page-shell">
            <PageHeading
                eyebrow="CISRS administration"
                title="Service request reports"
                description="Review campus service levels, handler workload, requests, and their audit history."
            />

            <form class="page-card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto_auto]" @submit.prevent="applyFilters">
                <label class="grid gap-1 text-sm">
                    From
                    <input v-model="filterForm.from" type="date" class="h-10 rounded-xl border border-input bg-background px-3" />
                </label>
                <label class="grid gap-1 text-sm">
                    To
                    <input v-model="filterForm.to" type="date" class="h-10 rounded-xl border border-input bg-background px-3" />
                </label>
                <label class="grid gap-1 text-sm">
                    Department
                    <select v-model="filterForm.department_id" class="h-10 rounded-xl border border-input bg-background px-3">
                        <option value="">All available departments</option>
                        <option v-for="department in departments" :key="department.id" :value="department.id">{{ department.name }}</option>
                    </select>
                </label>
                <button class="self-end rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">Apply filters</button>
                <a
                    :href="route('admin.reports.export', queryFilters())"
                    class="self-end rounded-xl border border-border bg-card px-4 py-2.5 text-center text-sm font-semibold hover:bg-muted"
                >
                    Export CSV
                </a>
            </form>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Report summary">
                <article class="page-card p-5">
                    <p class="text-sm text-muted-foreground">Requests</p>
                    <p class="mt-2 text-3xl font-semibold">{{ summary.total }}</p>
                </article>
                <article class="page-card p-5">
                    <p class="text-sm text-muted-foreground">Currently overdue</p>
                    <p class="mt-2 text-3xl font-semibold">{{ summary.overdue }}</p>
                </article>
                <article class="page-card p-5">
                    <p class="text-sm text-muted-foreground">SLA compliance</p>
                    <p class="mt-2 text-3xl font-semibold">{{ summary.sla.compliancePercent }}%</p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ summary.sla.met }} of {{ summary.sla.eligible }} resolved</p>
                </article>
                <article class="page-card p-5">
                    <p class="text-sm text-muted-foreground">Status totals</p>
                    <p v-for="(count, status) in summary.byStatus" :key="status" class="mt-1 flex justify-between gap-2 text-sm capitalize">
                        <span>{{ statusLabel(status) }}</span
                        ><span class="font-medium">{{ count }}</span>
                    </p>
                </article>
            </section>

            <section class="page-card overflow-hidden">
                <div class="border-b border-border px-4 py-4 sm:px-6">
                    <h2 class="text-lg font-semibold">Handler workload</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="page-table min-w-[640px]">
                        <thead class="bg-muted/50 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Handler</th>
                                <th class="px-4 py-3">Assigned</th>
                                <th class="px-4 py-3">Open</th>
                                <th class="px-4 py-3">Overdue</th>
                                <th class="px-4 py-3">SLA compliance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="handler in handlers" :key="handler.id">
                                <td class="px-4 py-3 font-medium">{{ handler.name }}</td>
                                <td class="px-4 py-3">{{ handler.assigned }}</td>
                                <td class="px-4 py-3">{{ handler.open }}</td>
                                <td class="px-4 py-3">{{ handler.overdue }}</td>
                                <td class="px-4 py-3">
                                    {{ handler.slaCompliancePercent }}%
                                    <span class="text-xs text-muted-foreground">({{ handler.slaMet }}/{{ handler.slaEligible }})</span>
                                </td>
                            </tr>
                            <tr v-if="handlers.length === 0">
                                <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">No handlers match these filters.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="grid gap-3">
                <article v-for="request in requests.data" :key="request.id" class="page-card grid gap-3 p-4 sm:grid-cols-[1fr_auto] sm:items-center">
                    <div class="grid gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold">{{ request.title }}</h2>
                            <span class="rounded-full bg-muted px-2.5 py-1 text-xs">{{ request.ticket_no }}</span>
                            <span class="rounded-full bg-primary/10 px-2.5 py-1 text-xs capitalize">{{ statusLabel(request.status) }}</span>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ request.department ?? 'No department' }} · {{ request.handler ?? 'Unassigned' }} · submitted
                            {{ readableDate(request.created_at) }}
                        </p>
                    </div>
                    <a :href="route('requests.show', { serviceRequest: request.id })" class="text-sm font-medium text-primary underline"
                        >View request</a
                    >
                </article>
                <p v-if="requests.data.length === 0" class="page-card p-6 text-center text-sm text-muted-foreground">
                    No requests match these filters.
                </p>
            </section>

            <nav v-if="requests.last_page > 1" class="page-pagination" aria-label="Request report pagination">
                <Link
                    v-for="link in requests.links"
                    :key="`request-${link.label}`"
                    :href="link.url ?? '#'"
                    class="rounded-lg border border-border px-3 py-2 text-sm"
                    :class="{ 'bg-primary text-primary-foreground': link.active, 'pointer-events-none opacity-50': !link.url }"
                >
                    {{ pageLabel(link.label) }}
                </Link>
            </nav>

            <section class="page-card overflow-hidden">
                <div class="border-b border-border px-4 py-4 sm:px-6">
                    <h2 class="text-lg font-semibold">Audit history</h2>
                    <p class="text-sm text-muted-foreground">History for requests matching the selected filters.</p>
                </div>
                <div class="divide-y divide-border">
                    <article v-for="activity in activities.data" :key="activity.id" class="grid gap-1 px-4 py-4 sm:px-6">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="font-medium">{{ activity.ticket_no }} · {{ activity.request_title }}</span>
                            <span class="capitalize text-muted-foreground">{{ statusLabel(activity.action) }}</span>
                            <span
                                v-if="activity.is_internal"
                                class="rounded-full bg-amber-500/10 px-2 py-0.5 text-xs text-amber-800 dark:text-amber-200"
                            >
                                Internal
                            </span>
                        </div>
                        <p v-if="activity.note" class="whitespace-pre-wrap text-sm text-muted-foreground">{{ activity.note }}</p>
                        <p class="text-xs text-muted-foreground">{{ activity.user ?? 'System' }} · {{ readableDate(activity.created_at) }}</p>
                    </article>
                    <p v-if="activities.data.length === 0" class="px-4 py-6 text-center text-sm text-muted-foreground">
                        No history for these filters.
                    </p>
                </div>
            </section>

            <nav v-if="activities.last_page > 1" class="page-pagination" aria-label="Audit history pagination">
                <Link
                    v-for="link in activities.links"
                    :key="`activity-${link.label}`"
                    :href="link.url ?? '#'"
                    class="rounded-lg border border-border px-3 py-2 text-sm"
                    :class="{ 'bg-primary text-primary-foreground': link.active, 'pointer-events-none opacity-50': !link.url }"
                >
                    {{ pageLabel(link.label) }}
                </Link>
            </nav>
        </main>
    </AppLayout>
</template>
