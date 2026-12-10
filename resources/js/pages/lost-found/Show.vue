<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';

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
    reporter: { name: string; email: string; phone: string | null };
    activities: { action: string; created_at: string | null; user_name: string | null }[];
    can_edit: boolean;
    can_close: boolean;
}

const props = defineProps<{
    report: ItemReport;
    statusMessage: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Lost & Found', href: '/lost-found' },
    { title: props.report.title, href: route('lost-found.show', { itemReport: props.report.id }) },
];

const closeLostReport = () => {
    if (window.confirm('Close this lost-item report?')) {
        router.post(route('lost-found.close', { itemReport: props.report.id }));
    }
};

const formatDate = (date: string) => new Date(`${date}T00:00:00`).toLocaleDateString();
const formatTimestamp = (date: string | null) => (date ? new Date(date).toLocaleString() : '');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="report.title" />

        <main class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
            <p v-if="statusMessage" class="rounded-md border border-green-600/30 bg-green-600/10 px-4 py-3 text-sm">
                {{ statusMessage }}
            </p>

            <article class="overflow-hidden rounded-lg border">
                <img v-if="report.photo_url" :src="report.photo_url" :alt="report.title" class="max-h-[28rem] w-full bg-muted object-contain" />
                <div class="flex flex-col gap-5 p-5">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="mb-2 flex gap-2 text-xs">
                                <span class="rounded-full bg-muted px-2.5 py-1 font-medium capitalize">{{ report.type }} item</span>
                                <span class="rounded-full bg-muted px-2.5 py-1 capitalize">{{ report.status }}</span>
                            </div>
                            <h1 class="text-2xl font-semibold">{{ report.title }}</h1>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Link
                                v-if="report.can_edit"
                                :href="route('lost-found.edit', { itemReport: report.id })"
                                class="rounded-md border px-3 py-2 text-sm"
                            >
                                Edit
                            </Link>
                            <button v-if="report.can_close" class="rounded-md border px-3 py-2 text-sm" @click="closeLostReport">
                                Close lost report
                            </button>
                        </div>
                    </header>

                    <p class="whitespace-pre-wrap text-sm leading-6">{{ report.description }}</p>

                    <dl class="grid gap-3 rounded-md bg-muted/50 p-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="font-medium">Category</dt>
                            <dd class="capitalize text-muted-foreground">{{ report.category.replace('_', ' ') }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium">Date lost or found</dt>
                            <dd class="text-muted-foreground">{{ formatDate(report.occurred_on) }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium">Location</dt>
                            <dd class="text-muted-foreground">{{ report.location }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium">Reported by</dt>
                            <dd class="text-muted-foreground">{{ report.reporter.name }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium">Contact email</dt>
                            <dd>
                                <a class="text-primary underline" :href="`mailto:${report.reporter.email}`">{{ report.reporter.email }}</a>
                            </dd>
                        </div>
                        <div v-if="report.reporter.phone">
                            <dt class="font-medium">Contact phone</dt>
                            <dd>
                                <a class="text-primary underline" :href="`tel:${report.reporter.phone}`">{{ report.reporter.phone }}</a>
                            </dd>
                        </div>
                    </dl>

                    <p v-if="report.type === 'found' && report.status === 'open'" class="rounded-md border p-3 text-sm text-muted-foreground">
                        Arrange an in-person meeting with the finder and prove ownership before taking the item. The in-app claim request flow is the
                        next implementation batch.
                    </p>
                </div>
            </article>

            <section class="rounded-lg border p-5">
                <h2 class="mb-3 font-semibold">Report history</h2>
                <ol class="grid gap-3">
                    <li v-for="(activity, index) in report.activities" :key="`${activity.action}-${index}`" class="border-l-2 pl-3 text-sm">
                        <p class="font-medium capitalize">{{ activity.action }}</p>
                        <p class="text-xs text-muted-foreground">{{ activity.user_name }} · {{ formatTimestamp(activity.created_at) }}</p>
                    </li>
                </ol>
            </section>

            <Link :href="route('lost-found.index')" class="text-sm text-primary underline-offset-4 hover:underline">Back to Lost & Found</Link>
        </main>
    </AppLayout>
</template>
