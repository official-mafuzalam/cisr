<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ClipboardList, Plus, Settings2, Users } from 'lucide-vue-next';
import { computed } from 'vue';

interface DashboardData {
    role: 'requester' | 'handler' | 'supervisor' | 'admin';
    open?: number;
    resolved?: number;
    closed?: number;
    assigned?: number;
    overdue?: number;
    queueTotal?: number;
    campusTotal?: number;
    byStatus?: Record<string, number>;
    queueByStatus?: Record<string, number>;
    handlerWorkload?: { id: number; name: string; assigned: number; open: number; overdue: number; resolved: number }[];
    byDepartment?: { id: number; name: string; total: number; byStatus: Record<string, number> }[];
}

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const dashboard = computed(() => page.props.dashboard as DashboardData);
const roleDescriptions = {
    requester: 'Submit a campus issue or service request, then review its status and updates.',
    handler: 'Review requests assigned to your department and coordinate the next steps.',
    supervisor: 'Review department requests and support your team’s coordination.',
    admin: 'Manage campus accounts and the reference data used to route requests.',
};
const roleDescription = computed(() => roleDescriptions[user.value.role]);

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];
const statusLabel = (status: string) => status.replaceAll('_', ' ');
</script>

<template>
    <Head title="Dashboard | CISRS" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="page-shell">
            <PageHeading eyebrow="Campus workspace" :title="`Welcome, ${user.name}`" :description="roleDescription">
                <template #actions>
                    <Link
                        :href="route('requests.create')"
                        class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        New request
                    </Link>
                </template>
            </PageHeading>

            <section class="campus-hero grid gap-8 rounded-3xl p-6 text-white shadow-lg md:grid-cols-[minmax(0,1.3fr)_minmax(16rem,0.7fr)] md:p-10">
                <div class="flex flex-col items-start justify-center">
                    <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium">
                        Campus Issue &amp; Service Request System
                    </p>
                    <h2 class="max-w-2xl font-serif text-3xl font-semibold leading-tight tracking-tight md:text-5xl">
                        The right details help campus teams respond.
                    </h2>
                    <p class="mt-4 max-w-xl text-sm leading-6 text-white/75 md:text-base">
                        Use the request workspace to submit a need, find your existing requests, and follow the conversation.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            :href="route('requests.create')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-sm hover:bg-white/90"
                        >
                            Submit a request <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                        <Link
                            :href="route('requests.index')"
                            class="rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/15"
                        >
                            View requests
                        </Link>
                    </div>
                </div>

                <div class="grid gap-3 self-center">
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                        <ClipboardList class="mb-5 size-7 text-amber-200" aria-hidden="true" />
                        <p class="text-sm font-semibold">Your campus support workspace</p>
                        <p class="mt-1 text-xs leading-5 text-white/70">Requests, status updates, and team communication in one place.</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <p class="text-xs font-medium uppercase tracking-wide text-white/60">Signed in as</p>
                        <p class="mt-1 font-semibold capitalize">{{ user.role }}</p>
                    </div>
                </div>
            </section>

            <section v-if="dashboard" class="grid gap-4">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article v-if="dashboard.role === 'requester'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Open requests</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.open }}</p>
                    </article>
                    <article v-if="dashboard.role === 'requester'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Resolved</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.resolved }}</p>
                    </article>
                    <article v-if="dashboard.role === 'requester'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Closed</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.closed }}</p>
                    </article>
                    <article v-if="dashboard.role === 'handler'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Assigned to you</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.assigned }}</p>
                    </article>
                    <article v-if="dashboard.role === 'handler' || dashboard.role === 'supervisor'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Overdue</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.overdue }}</p>
                    </article>
                    <article v-if="dashboard.role === 'supervisor'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Department open queue</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.queueTotal }}</p>
                    </article>
                    <article v-if="dashboard.role === 'admin'" class="page-card p-5">
                        <p class="text-sm text-muted-foreground">Campus requests</p>
                        <p class="mt-2 text-3xl font-semibold">{{ dashboard.campusTotal }}</p>
                    </article>
                    <article
                        v-if="dashboard.byStatus || dashboard.queueByStatus"
                        class="page-card p-5"
                        :class="{ 'sm:col-span-2 xl:col-span-2': dashboard.role === 'admin' || dashboard.role === 'supervisor' }"
                    >
                        <h2 class="font-semibold">Requests by status</h2>
                        <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                            <div
                                v-for="(count, status) in dashboard.byStatus ?? dashboard.queueByStatus"
                                :key="status"
                                class="flex min-w-0 items-center justify-between gap-2"
                            >
                                <dt class="truncate capitalize text-muted-foreground">{{ statusLabel(status) }}</dt>
                                <dd class="font-semibold tabular-nums">{{ count }}</dd>
                            </div>
                        </dl>
                    </article>
                </div>

                <section v-if="dashboard.role === 'supervisor' && dashboard.handlerWorkload" class="page-card overflow-hidden">
                    <div class="border-b border-border px-4 py-4 sm:px-6">
                        <h2 class="text-lg font-semibold">Department handler workload</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="page-table min-w-[560px]">
                            <thead class="bg-muted/50 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th scope="col">Handler</th>
                                    <th scope="col">Assigned</th>
                                    <th scope="col">Open</th>
                                    <th scope="col">Overdue</th>
                                    <th scope="col">Resolved</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-for="handler in dashboard.handlerWorkload" :key="handler.id">
                                    <th scope="row">{{ handler.name }}</th>
                                    <td>{{ handler.assigned }}</td>
                                    <td>{{ handler.open }}</td>
                                    <td>{{ handler.overdue }}</td>
                                    <td>{{ handler.resolved }}</td>
                                </tr>
                                <tr v-if="dashboard.handlerWorkload.length === 0">
                                    <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">No handler workload to display.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section v-if="dashboard.role === 'admin' && dashboard.byDepartment" class="page-card overflow-hidden">
                    <div class="border-b border-border px-4 py-4 sm:px-6">
                        <h2 class="text-lg font-semibold">Requests by department</h2>
                    </div>
                    <div class="divide-y divide-border">
                        <article
                            v-for="department in dashboard.byDepartment"
                            :key="department.id"
                            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6"
                        >
                            <h3 class="font-medium">{{ department.name }}</h3>
                            <p class="text-sm text-muted-foreground">{{ department.total }} total</p>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                <span v-for="(count, status) in department.byStatus" :key="status" class="capitalize">
                                    {{ statusLabel(status) }}: {{ count }}
                                </span>
                            </div>
                        </article>
                        <p v-if="dashboard.byDepartment.length === 0" class="px-4 py-6 text-center text-sm text-muted-foreground">
                            No departments to display.
                        </p>
                    </div>
                </section>
            </section>

            <section class="grid gap-4 md:grid-cols-2">
                <article class="page-card flex flex-col p-5">
                    <span class="mb-4 flex size-11 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <ClipboardList class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="font-semibold">Requests</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-muted-foreground">
                        Find campus issues and service requests available to your account, and open a request for its details.
                    </p>
                    <Link
                        :href="route('requests.index')"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline"
                    >
                        Go to requests <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </article>
                <article class="page-card flex flex-col p-5">
                    <span class="mb-4 flex size-11 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <Plus class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="font-semibold">Create a request</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-muted-foreground">
                        Describe the issue or service you need and include a campus location when it is relevant.
                    </p>
                    <Link
                        :href="route('requests.create')"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline"
                    >
                        Start a request <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </article>
            </section>

            <section v-if="user.role === 'admin'" class="page-card p-5 md:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="page-eyebrow">Administration</p>
                        <h2 class="mt-1 text-xl font-semibold">Manage the campus workspace</h2>
                        <p class="mt-1 text-sm text-muted-foreground">Maintain user access and request-routing information.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            :href="route('admin.users.index')"
                            class="inline-flex items-center gap-2 rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold hover:bg-muted"
                        >
                            <Users class="size-4" aria-hidden="true" />
                            Users
                        </Link>
                        <Link
                            :href="route('admin.departments.index')"
                            class="inline-flex items-center gap-2 rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold hover:bg-muted"
                        >
                            <Settings2 class="size-4" aria-hidden="true" />
                            Master data
                        </Link>
                        <Link
                            :href="route('admin.reports.index')"
                            class="inline-flex items-center gap-2 rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold hover:bg-muted"
                        >
                            <ClipboardList class="size-4" aria-hidden="true" />
                            Reports
                        </Link>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t pt-4 text-sm">
                    <Link :href="route('admin.departments.index')" class="text-primary hover:underline">Departments</Link>
                    <Link :href="route('admin.categories.index')" class="text-primary hover:underline">Categories</Link>
                    <Link :href="route('admin.locations.index')" class="text-primary hover:underline">Locations</Link>
                </div>
            </section>

            <section v-if="user.role === 'supervisor'" class="page-card flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="page-eyebrow">Department insights</p>
                    <h2 class="mt-1 text-lg font-semibold">Review service performance</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Explore request volume, handler workload, and audit history.</p>
                </div>
                <Link
                    :href="route('admin.reports.index')"
                    class="inline-flex w-fit items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                >
                    View reports <ArrowRight class="size-4" aria-hidden="true" />
                </Link>
            </section>
        </main>
    </AppLayout>
</template>
