<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface AdminItemReport {
    id: number;
    type: string;
    title: string;
    description: string;
    location: string;
    status: string;
    reporter: { name: string; email: string };
    moderated_at: string | null;
    moderation_reason: string | null;
    moderator_name: string | null;
}

interface PageData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    reports: PageData<AdminItemReport>;
    filters: { q: string };
    status: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Lost & Found moderation', href: '/admin/lost-found' },
];

const search = useForm({ q: props.filters.q });
const moderationForm = useForm<{ reason: string; report?: string }>({ reason: '' });
const moderatingReportId = ref<number | null>(null);

const applySearch = () => {
    router.get(route('admin.lost-found.index'), { q: search.q || undefined }, { preserveState: true, replace: true });
};

const beginHide = (report: AdminItemReport) => {
    moderatingReportId.value = report.id;
    moderationForm.reset();
    moderationForm.clearErrors();
};

const hideReport = (report: AdminItemReport) => {
    moderationForm.post(route('admin.lost-found.hide', { itemReport: report.id }), {
        preserveScroll: true,
        onSuccess: () => {
            moderatingReportId.value = null;
            moderationForm.reset();
        },
    });
};

const restoreReport = (report: AdminItemReport) => {
    router.post(route('admin.lost-found.restore', { itemReport: report.id }), {}, { preserveScroll: true });
};

const goToPage = (pageNumber: number) => {
    router.get(route('admin.lost-found.index'), { q: search.q || undefined, page: pageNumber }, { preserveState: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Lost & Found moderation" />

        <main class="page-shell">
            <PageHeading
                eyebrow="Administration"
                title="Report moderation"
                description="Review reports and hide inappropriate listings without deleting their history."
            />

            <p v-if="status" class="page-card border-emerald-600/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">{{ status }}</p>

            <form class="page-card flex flex-wrap gap-2 p-4" @submit.prevent="applySearch">
                <input
                    v-model="search.q"
                    type="search"
                    maxlength="100"
                    placeholder="Search reports or reporter email"
                    aria-label="Search reports or reporter email"
                    class="h-11 w-full max-w-md rounded-xl border border-input bg-background px-3 text-sm"
                />
                <button class="h-11 rounded-xl border border-border bg-card px-4 text-sm font-semibold hover:bg-muted">Search</button>
            </form>

            <section class="grid gap-4">
                <article v-for="report in reports.data" :key="report.id" class="page-card grid gap-4 p-4 md:grid-cols-[1fr_auto] md:p-6">
                    <div class="grid gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-medium">{{ report.title }}</h2>
                            <span class="rounded-full bg-muted px-2.5 py-1 text-xs capitalize">{{ report.type }} · {{ report.status }}</span>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs"
                                :class="
                                    report.moderated_at
                                        ? 'bg-destructive/10 text-destructive'
                                        : 'bg-emerald-600/10 text-emerald-800 dark:text-emerald-200'
                                "
                            >
                                {{ report.moderated_at ? 'Hidden' : 'Visible' }}
                            </span>
                        </div>
                        <p class="whitespace-pre-wrap text-sm">{{ report.description }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ report.location }} · Reported by {{ report.reporter.name }} ({{ report.reporter.email }})
                        </p>
                        <p v-if="report.moderated_at" class="rounded-md bg-muted/50 p-3 text-sm">
                            <span class="font-medium">Moderation reason:</span> {{ report.moderation_reason }}
                            <span v-if="report.moderator_name" class="block text-xs text-muted-foreground"
                                >Actioned by {{ report.moderator_name }}</span
                            >
                        </p>
                        <a :href="route('lost-found.show', { itemReport: report.id })" class="w-fit text-sm text-primary underline"> View report </a>

                        <form
                            v-if="moderatingReportId === report.id"
                            class="grid gap-3 rounded-2xl border border-border bg-background p-4"
                            @submit.prevent="hideReport(report)"
                        >
                            <label :for="`reason-${report.id}`" class="text-sm font-medium">Reason for hiding this report</label>
                            <textarea
                                :id="`reason-${report.id}`"
                                v-model="moderationForm.reason"
                                required
                                minlength="5"
                                maxlength="500"
                                rows="3"
                                class="min-h-28 w-full rounded-xl border border-input bg-background px-3 py-2.5 text-sm leading-6"
                            />
                            <p v-if="moderationForm.errors.reason || moderationForm.errors.report" role="alert" class="text-sm text-destructive">
                                {{ moderationForm.errors.reason || moderationForm.errors.report }}
                            </p>
                            <div class="flex gap-2">
                                <button
                                    :disabled="moderationForm.processing"
                                    class="rounded-xl bg-destructive px-3 py-2 text-sm font-semibold text-destructive-foreground disabled:opacity-50"
                                >
                                    Hide report
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl border border-border bg-card px-3 py-2 text-sm font-medium hover:bg-muted"
                                    @click="moderatingReportId = null"
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="flex h-fit gap-2">
                        <button
                            v-if="!report.moderated_at && moderatingReportId !== report.id"
                            type="button"
                            class="rounded-xl border border-border bg-card px-3 py-2 text-sm font-semibold hover:bg-muted"
                            @click="beginHide(report)"
                        >
                            Hide
                        </button>
                        <button
                            v-else-if="report.moderated_at"
                            type="button"
                            class="rounded-xl border border-border bg-card px-3 py-2 text-sm font-semibold hover:bg-muted"
                            @click="restoreReport(report)"
                        >
                            Restore
                        </button>
                    </div>
                </article>

                <p v-if="reports.data.length === 0" class="page-card p-8 text-center text-sm text-muted-foreground">No reports found.</p>
            </section>

            <nav v-if="reports.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Report moderation pagination">
                <button
                    :disabled="reports.current_page <= 1"
                    class="rounded-xl border border-border bg-card px-3 py-2 font-medium hover:bg-muted disabled:opacity-50"
                    @click="goToPage(reports.current_page - 1)"
                >
                    Previous
                </button>
                <span>Page {{ reports.current_page }} of {{ reports.last_page }} ({{ reports.total }} reports)</span>
                <button
                    :disabled="reports.current_page >= reports.last_page"
                    class="rounded-xl border border-border bg-card px-3 py-2 font-medium hover:bg-muted disabled:opacity-50"
                    @click="goToPage(reports.current_page + 1)"
                >
                    Next
                </button>
            </nav>
        </main>
    </AppLayout>
</template>
