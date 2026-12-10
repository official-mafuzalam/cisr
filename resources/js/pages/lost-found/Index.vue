<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';

interface Option {
    value: string;
    label: string;
}

interface Reporter {
    id: number;
    name: string;
    email: string;
    phone: string | null;
}

interface ItemReport {
    id: number;
    type: string;
    title: string;
    description: string;
    category: string;
    occurred_on: string;
    location: string;
    status: string;
    photo_url: string | null;
    reporter: Reporter;
}

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { label: string; url: string | null; active: boolean }[];
}

const props = defineProps<{
    reports: Paginated<ItemReport>;
    filters: { q?: string; type?: string; category?: string; status: string };
    types: Option[];
    categories: Option[];
    statuses: Option[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Lost & Found', href: '/lost-found' },
];

const applyFilters = (values: Partial<typeof props.filters> = {}) => {
    router.get(
        route('lost-found.index'),
        {
            q: values.q ?? props.filters.q ?? undefined,
            type: values.type ?? props.filters.type ?? undefined,
            category: values.category ?? props.filters.category ?? undefined,
            status: values.status ?? props.filters.status,
        },
        { preserveState: true, replace: true },
    );
};

const search = (event: Event) => {
    const form = event.target as HTMLFormElement;
    const data = new FormData(form);
    applyFilters({ q: String(data.get('q') ?? '') });
};

const updateFilter = (key: 'type' | 'category' | 'status', event: Event) => {
    applyFilters({ [key]: (event.target as HTMLSelectElement).value });
};

const formatDate = (date: string) => new Date(`${date}T00:00:00`).toLocaleDateString();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Lost & Found" />

        <main class="flex flex-col gap-6 p-4 md:p-6">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold">Campus Lost & Found</h1>
                    <p class="text-sm text-muted-foreground">Browse lost and found item reports from the campus community.</p>
                </div>
                <Link :href="route('lost-found.create')" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                    Report an item
                </Link>
            </header>

            <form class="grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="search">
                <input
                    name="q"
                    type="search"
                    :value="filters.q"
                    maxlength="100"
                    placeholder="Search reports"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                />
                <select
                    :value="filters.type ?? ''"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    @change="updateFilter('type', $event)"
                >
                    <option value="">All report types</option>
                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
                <select
                    :value="filters.category ?? ''"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    @change="updateFilter('category', $event)"
                >
                    <option value="">All categories</option>
                    <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                </select>
                <select
                    :value="filters.status"
                    class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    @change="updateFilter('status', $event)"
                >
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
                <button class="h-10 rounded-md border px-4 text-sm">Search</button>
            </form>

            <p v-if="reports.total === 0" class="rounded-lg border p-8 text-center text-sm text-muted-foreground">
                No item reports match these filters.
            </p>

            <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="report in reports.data" :key="report.id" class="overflow-hidden rounded-lg border">
                    <Link :href="route('lost-found.show', { itemReport: report.id })" class="block">
                        <img v-if="report.photo_url" :src="report.photo_url" :alt="report.title" class="h-48 w-full object-cover" />
                        <div class="flex flex-col gap-3 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium capitalize">{{ report.type }}</span>
                                <span class="text-xs capitalize text-muted-foreground">{{ report.status }}</span>
                            </div>
                            <div>
                                <h2 class="font-semibold">{{ report.title }}</h2>
                                <p class="mt-1 line-clamp-3 text-sm text-muted-foreground">{{ report.description }}</p>
                            </div>
                            <dl class="grid gap-1 text-xs text-muted-foreground">
                                <div>
                                    <dt class="inline font-medium">Category:</dt>
                                    <dd class="inline capitalize">{{ report.category.replace('_', ' ') }}</dd>
                                </div>
                                <div>
                                    <dt class="inline font-medium">Location:</dt>
                                    <dd class="inline">{{ report.location }}</dd>
                                </div>
                                <div>
                                    <dt class="inline font-medium">Date:</dt>
                                    <dd class="inline">{{ formatDate(report.occurred_on) }}</dd>
                                </div>
                                <div>
                                    <dt class="inline font-medium">Contact:</dt>
                                    <dd class="inline">{{ report.reporter.email }}</dd>
                                </div>
                                <div v-if="report.reporter.phone">
                                    <dt class="inline font-medium">Phone:</dt>
                                    <dd class="inline">{{ report.reporter.phone }}</dd>
                                </div>
                            </dl>
                        </div>
                    </Link>
                </article>
            </div>

            <nav v-if="reports.last_page > 1" class="flex flex-wrap justify-center gap-2" aria-label="Report pagination">
                <Link
                    v-for="link in reports.links"
                    :key="`${link.label}-${link.active}`"
                    :href="link.url ?? route('lost-found.index')"
                    class="rounded-md border px-3 py-2 text-sm"
                    :class="{ 'bg-primary text-primary-foreground': link.active, 'pointer-events-none opacity-50': !link.url }"
                >
                    {{ link.label.replace('&laquo;', '').replace('&raquo;', '').trim() }}
                </Link>
            </nav>
        </main>
    </AppLayout>
</template>
