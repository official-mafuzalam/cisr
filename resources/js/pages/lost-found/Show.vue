<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

interface ItemClaim {
    id: number;
    message: string;
    status: string;
    created_at: string;
    claimant: { id: number; name: string; email: string; phone: string | null };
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
    is_moderated: boolean;
    moderation_reason: string | null;
    photo_url: string | null;
    reporter: { id: number; name: string; email: string; phone: string | null };
    activities: { action: string; created_at: string | null; user_name: string | null }[];
    can_claim: boolean;
    can_manage_claims: boolean;
    can_mark_returned: boolean;
    my_claim: ItemClaim | null;
    claims: ItemClaim[];
    can_edit: boolean;
    can_close: boolean;
}

const props = defineProps<{
    report: ItemReport;
    statusMessage: string | null;
}>();

const claimForm = useForm<{ message: string; claim?: string }>({ message: '' });
const returnForm = useForm<{ claim_id: number | null; report?: string }>({ claim_id: null });

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Lost & Found', href: '/lost-found' },
    { title: props.report.title, href: route('lost-found.show', { itemReport: props.report.id }) },
];

const submitClaim = () => {
    claimForm.post(route('lost-found.claims.store', { itemReport: props.report.id }), {
        preserveScroll: true,
        onSuccess: () => claimForm.reset(),
    });
};

const markReturned = (claim: ItemClaim) => {
    if (window.confirm(`Confirm that you met ${claim.claimant.name}, verified ownership in person, and handed over the item?`)) {
        returnForm.claim_id = claim.id;
        returnForm.post(route('lost-found.return', { itemReport: props.report.id }), { preserveScroll: true });
    }
};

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

        <main class="page-shell page-shell--narrow">
            <p
                v-if="statusMessage"
                class="rounded-xl border border-emerald-600/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
            >
                {{ statusMessage }}
            </p>
            <p
                v-if="report.is_moderated"
                class="rounded-xl border border-amber-600/30 bg-amber-600/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-200"
            >
                This report is hidden pending administrative review. New claims and handovers are paused.
                <span v-if="report.moderation_reason" class="mt-1 block">Review note: {{ report.moderation_reason }}</span>
            </p>

            <article class="page-card overflow-hidden">
                <img v-if="report.photo_url" :src="report.photo_url" :alt="report.title" class="max-h-[28rem] w-full bg-muted object-contain" />
                <div class="flex flex-col gap-5 p-5">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="mb-2 flex gap-2 text-xs">
                                <span class="rounded-full bg-muted px-2.5 py-1 font-medium capitalize">{{ report.type }} item</span>
                                <span class="rounded-full bg-muted px-2.5 py-1 capitalize">{{ report.status }}</span>
                            </div>
                            <h1 class="font-serif text-3xl font-semibold tracking-tight">{{ report.title }}</h1>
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

                    <dl class="grid gap-3 rounded-2xl bg-muted/60 p-4 text-sm sm:grid-cols-2 md:p-5">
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
                </div>
            </article>

            <section
                v-if="report.type === 'found' && (report.status === 'open' || report.my_claim || report.can_manage_claims)"
                class="page-card p-5 md:p-6"
            >
                <h2 class="mb-2 font-semibold">{{ report.status === 'open' ? 'Claim this item' : 'Claim history' }}</h2>
                <p v-if="report.status === 'open'" class="mb-4 text-sm text-muted-foreground">
                    Claims are visible only to you and the finder. Do not include sensitive identity documents or numbers. Ownership must be verified
                    in person before handover.
                </p>

                <p v-if="returnForm.errors.claim_id || returnForm.errors.report" role="alert" class="mb-3 text-sm text-destructive">
                    {{ returnForm.errors.claim_id || returnForm.errors.report }}
                </p>

                <form v-if="report.can_claim" class="grid gap-3" @submit.prevent="submitClaim">
                    <label for="claim-message" class="text-sm font-medium">Why do you believe this item is yours?</label>
                    <textarea
                        id="claim-message"
                        v-model="claimForm.message"
                        required
                        minlength="10"
                        maxlength="1000"
                        rows="4"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        placeholder="Describe identifying details you can verify with the finder."
                    />
                    <p v-if="claimForm.errors.message" class="text-sm text-destructive">{{ claimForm.errors.message }}</p>
                    <p v-if="claimForm.errors.claim" role="alert" class="text-sm text-destructive">{{ claimForm.errors.claim }}</p>
                    <button
                        type="submit"
                        :disabled="claimForm.processing"
                        class="w-fit rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                    >
                        Submit claim
                    </button>
                </form>

                <div v-else-if="report.my_claim" class="rounded-2xl bg-muted/60 p-4 text-sm">
                    <p class="font-medium capitalize">Your claim: {{ report.my_claim.status.replace('_', ' ') }}</p>
                    <p class="mt-2 whitespace-pre-wrap text-muted-foreground">{{ report.my_claim.message }}</p>
                    <p class="mt-2 text-xs text-muted-foreground">Contact the finder to arrange in-person ownership verification.</p>
                </div>
                <p v-else-if="!report.can_manage_claims" class="text-sm text-muted-foreground">You cannot submit a claim for this report.</p>

                <div v-if="report.can_manage_claims" class="mt-5 border-t pt-4">
                    <h3 class="mb-3 text-sm font-semibold">Submitted claims</h3>
                    <p v-if="report.claims.length === 0" class="text-sm text-muted-foreground">No one has claimed this item yet.</p>
                    <ul v-else class="grid gap-3">
                        <li v-for="claim in report.claims" :key="claim.id" class="grid gap-3 rounded-2xl bg-muted/60 p-4 sm:grid-cols-[1fr_auto]">
                            <div class="grid gap-1 text-sm">
                                <p class="font-medium">
                                    {{ claim.claimant.name }} · <span class="capitalize">{{ claim.status.replace('_', ' ') }}</span>
                                </p>
                                <p class="whitespace-pre-wrap">{{ claim.message }}</p>
                                <p>
                                    <a class="text-primary underline" :href="`mailto:${claim.claimant.email}`">{{ claim.claimant.email }}</a>
                                    <a v-if="claim.claimant.phone" class="ml-3 text-primary underline" :href="`tel:${claim.claimant.phone}`">
                                        {{ claim.claimant.phone }}
                                    </a>
                                </p>
                                <p class="text-xs text-muted-foreground">Submitted {{ formatTimestamp(claim.created_at) }}</p>
                            </div>
                            <button
                                v-if="report.can_mark_returned && claim.status === 'pending'"
                                type="button"
                                :disabled="returnForm.processing"
                                class="h-fit rounded-md border px-3 py-2 text-sm"
                                @click="markReturned(claim)"
                            >
                                Confirm handover
                            </button>
                        </li>
                    </ul>
                </div>
            </section>

            <section class="page-card p-5 md:p-6">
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
