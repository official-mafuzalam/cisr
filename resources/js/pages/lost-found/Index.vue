<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarDays, MapPin, PackageSearch } from 'lucide-vue-next';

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

        <main class="page-shell">
            <PageHeading
                title="Browse campus items"
                description="Search lost and found reports shared by your university community."
                eyebrow="Lost & Found board"
            >
                <template #actions>
                    <Link
                        :href="route('lost-found.create')"
                        class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
                    >
                        Report an item
                    </Link>
                </template>
            </PageHeading>

            <form
                class="page-card grid min-w-0 grid-cols-1 gap-3 p-4 sm:grid-cols-2 md:p-5 xl:grid-cols-[minmax(0,1.4fr)_repeat(3,minmax(0,1fr))_auto]"
                @submit.prevent="search"
            >
                <label class="sr-only" for="report-search">Search items</label>
                <input
                    id="report-search"
                    name="q"
                    type="search"
                    :value="filters.q"
                    maxlength="100"
                    placeholder="Item, detail, or place"
                    aria-label="Search item reports"
                    class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                />
                <label class="sr-only" for="report-type">Report type</label>
                <select
                    id="report-type"
                    :value="filters.type ?? ''"
                    class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                    @change="updateFilter('type', $event)"
                >
                    <option value="">All types</option>
                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
                <label class="sr-only" for="report-category">Category</label>
                <select
                    id="report-category"
                    :value="filters.category ?? ''"
                    class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                    @change="updateFilter('category', $event)"
                >
                    <option value="">All categories</option>
                    <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                </select>
                <label class="sr-only" for="report-status">Status</label>
                <select
                    id="report-status"
                    :value="filters.status"
                    class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                    @change="updateFilter('status', $event)"
                >
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
                <button type="submit" class="h-11 w-full rounded-xl border border-border bg-card px-5 text-sm font-semibold hover:bg-muted xl:w-auto">
                    Search
                </button>
            </form>

            <section v-if="reports.total === 0" class="page-empty flex flex-col items-center py-14">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-accent text-accent-foreground">
                    <PackageSearch class="size-7" aria-hidden="true" />
                </span>
                <h2 class="mt-4 text-lg font-semibold">No reports match your search</h2>
                <p class="mt-2 max-w-md text-sm leading-6 text-muted-foreground">
                    Try a different keyword or filter, or publish a report to help someone on campus.
                </p>
                <Link :href="route('lost-found.create')" class="mt-5 text-sm font-semibold text-primary hover:underline">Create a report</Link>
            </section>

            <div v-else class="grid min-w-0 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="report in reports.data"
                    :key="report.id"
                    class="page-card group min-w-0 overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-lg"
                >
                    <Link :href="route('lost-found.show', { itemReport: report.id })" class="block h-full">
                        <img v-if="report.photo_url" :src="report.photo_url" :alt="report.title" class="h-52 w-full bg-muted object-cover" />
                        <div v-else class="flex h-52 flex-col items-center justify-center gap-3 bg-muted/70 text-muted-foreground">
                            <PackageSearch class="size-8" aria-hidden="true" />
                            <span class="text-xs font-medium">No photo provided</span>
                        </div>
                        <div class="flex flex-col gap-4 p-5">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                    :class="
                                        report.type === 'found'
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                                            : 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300'
                                    "
                                >
                                    {{ report.type }} item
                                </span>
                                <span class="text-xs font-medium capitalize text-muted-foreground">{{ report.status }}</span>
                            </div>
                            <div class="flex-1">
                                <h2 class="text-lg font-semibold tracking-tight group-hover:text-primary">{{ report.title }}</h2>
                                <p class="mt-2 line-clamp-3 text-sm leading-6 text-muted-foreground">{{ report.description }}</p>
                            </div>
                            <div class="grid gap-2 border-t pt-4 text-xs text-muted-foreground">
                                <p class="flex items-center gap-2">
                                    <MapPin class="size-4 shrink-0 text-primary" aria-hidden="true" />{{ report.location }}
                                </p>
                                <p class="flex items-center gap-2">
                                    <CalendarDays class="size-4 shrink-0 text-primary" aria-hidden="true" />{{ formatDate(report.occurred_on) }}
                                    <span class="ml-auto capitalize">{{ report.category.replace('_', ' ') }}</span>
                                </p>
                                <p class="truncate pt-1 text-[11px]">Contact: {{ report.reporter.email }}</p>
                            </div>
                        </div>
                    </Link>
                </article>
            </div>

            <nav v-if="reports.last_page > 1" class="page-pagination" aria-label="Report pagination">
                <Link
                    v-for="link in reports.links"
                    :key="`${link.label}-${link.active}`"
                    :href="link.url ?? route('lost-found.index')"
                    class="rounded-xl border border-border bg-card px-3 py-2 text-sm font-medium hover:bg-muted"
                    :class="{ 'bg-primary text-primary-foreground': link.active, 'pointer-events-none opacity-50': !link.url }"
                >
                    {{ link.label.replace('&laquo;', '').replace('&raquo;', '').trim() }}
                </Link>
            </nav>
        </main>
    </AppLayout>
</template>
