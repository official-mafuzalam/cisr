<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface ServiceRequestPage {
    id: number;
    ticket_no: string;
    type: string;
    title: string;
    description: string;
    status: string;
    priority: string;
    due_at: string | null;
    created_at: string;
    category: { id: number; name: string };
    department: { id: number; name: string };
    location: { id: number; name: string } | null;
    location_detail: string | null;
    handler: { id: number; name: string } | null;
    assigned_to: number | null;
    resolution_note: string | null;
    rejection_reason: string | null;
    can_assign: boolean;
    assignment_candidates: { id: number; name: string }[];
    can_transition: boolean;
    available_transitions: string[];
    can_reject: boolean;
    can_close: boolean;
    can_reopen: boolean;
    can_feedback: boolean;
    feedback: { id: number; rating: number; comment: string | null; created_at: string | null } | null;
    can_edit: boolean;
    can_cancel: boolean;
    can_comment: boolean;
    can_internal_note: boolean;
    comments: {
        id: number;
        body: string;
        is_internal: boolean;
        created_at: string;
        user: { id: number; name: string };
    }[];
    attachments: { id: number; original_name: string; size_kb: number; download_url: string }[];
    activities: {
        id: number;
        action: string;
        from_value: string | null;
        to_value: string | null;
        note: string | null;
        created_at: string;
        user: { id: number; name: string } | null;
    }[];
}

interface LocationOption {
    id: number;
    name: string;
}

const props = defineProps<{
    request: ServiceRequestPage;
    locations: LocationOption[];
    status: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Requests', href: '/requests' },
    { title: props.request.ticket_no, href: `/requests/${props.request.id}` },
];

const editForm = useForm({
    title: props.request.title,
    description: props.request.description,
    location_id: props.request.location ? String(props.request.location.id) : '',
    location_detail: props.request.location_detail ?? '',
});
const commentForm = useForm({ body: '', is_internal: false });
const assignmentForm = useForm({ assigned_to: props.request.assigned_to ? String(props.request.assigned_to) : '', note: '' });
const transitionForm = useForm({ status: props.request.available_transitions[0] ?? '', note: '' });
const rejectForm = useForm({ reason: '' });
const closeForm = useForm({});
const reopenForm = useForm({ note: '' });
const feedbackForm = useForm({ rating: 5, comment: '' });
const cancelError = ref<string | undefined>();

const update = () => {
    editForm.put(route('requests.update', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const addComment = () => {
    commentForm.post(route('requests.comments.store', { serviceRequest: props.request.id }), {
        preserveScroll: true,
        onSuccess: () => {
            commentForm.body = '';
            commentForm.is_internal = false;
        },
    });
};

const assignRequest = () => {
    assignmentForm.put(route('requests.assignment.update', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const updateStatus = () => {
    transitionForm.patch(route('requests.status.update', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const rejectRequest = () => {
    rejectForm.post(route('requests.reject', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const closeRequest = () => {
    closeForm.post(route('requests.close', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const reopenRequest = () => {
    reopenForm.post(route('requests.reopen', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const submitFeedback = () => {
    feedbackForm.post(route('requests.feedback.store', { serviceRequest: props.request.id }), { preserveScroll: true });
};

const cancelRequest = () => {
    if (window.confirm('Cancel this request?')) {
        cancelError.value = undefined;
        router.post(
            route('requests.cancel', { serviceRequest: props.request.id }),
            {},
            {
                preserveScroll: true,
                onError: (errors) => {
                    cancelError.value = errors.status;
                },
            },
        );
    }
};

const displayDate = (value: string | null) => (value ? new Date(value).toLocaleString() : '—');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="request.ticket_no" />

        <main class="page-shell page-shell--wide grid w-full gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
            <section class="flex flex-col gap-5">
                <p
                    v-if="status"
                    class="rounded-xl border border-emerald-600/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ status }}
                </p>
                <header class="page-card p-5 md:p-7">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-muted-foreground">{{ request.ticket_no }}</p>
                            <h1 class="mt-1 font-serif text-3xl font-semibold tracking-tight">{{ request.title }}</h1>
                        </div>
                        <div class="flex gap-2 text-sm">
                            <span class="rounded-full border px-3 py-1 capitalize">{{ request.status.replaceAll('_', ' ') }}</span>
                            <span class="rounded-full border px-3 py-1 capitalize">{{ request.priority }}</span>
                        </div>
                    </div>
                    <p class="mt-5 whitespace-pre-wrap text-sm leading-6">{{ request.description }}</p>
                </header>

                <section class="page-card p-5">
                    <h2 class="font-semibold">Attachments</h2>
                    <ul v-if="request.attachments.length" class="mt-3 divide-y">
                        <li v-for="attachment in request.attachments" :key="attachment.id" class="py-2">
                            <a :href="attachment.download_url" class="text-sm text-primary underline-offset-4 hover:underline">
                                {{ attachment.original_name }}
                            </a>
                            <span class="ml-2 text-xs text-muted-foreground">{{ attachment.size_kb }} KB</span>
                        </li>
                    </ul>
                    <p v-else class="mt-2 text-sm text-muted-foreground">No attachments.</p>
                </section>

                <section class="page-card p-5">
                    <h2 class="font-semibold">Comments</h2>
                    <ul v-if="request.comments.length" class="mt-3 divide-y">
                        <li v-for="comment in request.comments" :key="comment.id" class="py-3">
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span class="font-medium">{{ comment.user.name }}</span>
                                <span v-if="comment.is_internal" class="rounded-full border px-2 py-0.5 text-xs">Internal note</span>
                                <time class="text-xs text-muted-foreground">{{ displayDate(comment.created_at) }}</time>
                            </div>
                            <p class="mt-2 whitespace-pre-wrap text-sm leading-6">{{ comment.body }}</p>
                        </li>
                    </ul>
                    <p v-else class="mt-2 text-sm text-muted-foreground">No comments yet.</p>

                    <form v-if="request.can_comment || request.can_internal_note" class="mt-4 grid gap-3" @submit.prevent="addComment">
                        <label for="comment-body" class="text-sm font-medium">Add a comment</label>
                        <textarea
                            id="comment-body"
                            v-model="commentForm.body"
                            required
                            maxlength="5000"
                            rows="4"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="commentForm.errors.body" />
                        <label v-if="request.can_internal_note" class="flex items-center gap-2 text-sm">
                            <input v-model="commentForm.is_internal" type="checkbox" class="rounded border-input" />
                            Staff-only internal note
                        </label>
                        <button
                            :disabled="commentForm.processing"
                            class="w-fit rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            {{ commentForm.processing ? 'Sending…' : 'Post comment' }}
                        </button>
                    </form>
                </section>

                <section class="page-card p-5">
                    <h2 class="font-semibold">Activity</h2>
                    <ol class="mt-3 divide-y">
                        <li v-for="activity in request.activities" :key="activity.id" class="py-3">
                            <p class="text-sm">
                                <span class="font-medium">{{ activity.user?.name ?? 'System' }}</span>
                                {{ activity.action.replaceAll('_', ' ') }}
                                <span v-if="activity.to_value" class="capitalize">— {{ activity.to_value.replaceAll('_', ' ') }}</span>
                            </p>
                            <p v-if="activity.note" class="mt-1 text-sm text-muted-foreground">{{ activity.note }}</p>
                            <time class="mt-1 block text-xs text-muted-foreground">{{ displayDate(activity.created_at) }}</time>
                        </li>
                    </ol>
                </section>
            </section>

            <aside class="flex flex-col gap-5">
                <section class="page-card p-5">
                    <h2 class="font-semibold">Request details</h2>
                    <dl class="mt-3 space-y-3 text-sm">
                        <div>
                            <dt class="text-muted-foreground">Type</dt>
                            <dd class="capitalize">{{ request.type }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Category</dt>
                            <dd>{{ request.category.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Department</dt>
                            <dd>{{ request.department.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Location</dt>
                            <dd>{{ request.location?.name ?? '—' }} {{ request.location_detail }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Handler</dt>
                            <dd>{{ request.handler?.name ?? 'Unassigned' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Due</dt>
                            <dd>{{ displayDate(request.due_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Submitted</dt>
                            <dd>{{ displayDate(request.created_at) }}</dd>
                        </div>
                    </dl>
                </section>

                <section v-if="request.resolution_note || request.rejection_reason" class="page-card space-y-4 p-5">
                    <div v-if="request.resolution_note">
                        <h2 class="font-semibold">Resolution note</h2>
                        <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-muted-foreground">{{ request.resolution_note }}</p>
                    </div>
                    <div v-if="request.rejection_reason">
                        <h2 class="font-semibold">Rejection reason</h2>
                        <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-muted-foreground">{{ request.rejection_reason }}</p>
                    </div>
                </section>

                <section v-if="request.can_assign" class="page-card p-5">
                    <h2 class="font-semibold">Assign request</h2>
                    <form class="mt-4 grid gap-3" @submit.prevent="assignRequest">
                        <label for="assigned_to" class="text-sm font-medium">Handler</label>
                        <select
                            id="assigned_to"
                            v-model="assignmentForm.assigned_to"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="" disabled>Select a handler</option>
                            <option v-for="candidate in request.assignment_candidates" :key="candidate.id" :value="String(candidate.id)">
                                {{ candidate.name }}
                            </option>
                        </select>
                        <p v-if="request.assignment_candidates.length === 0" class="text-sm text-destructive">
                            No active handler in {{ request.department?.name ?? 'this department' }}. Create one under Admin → Users with this
                            department.
                        </p>
                        <InputError :message="assignmentForm.errors.assigned_to" />
                        <InputError :message="(assignmentForm.errors as Record<string, string>).status" />
                        <label for="assignment-note" class="text-sm font-medium">Assignment note (optional)</label>
                        <textarea
                            id="assignment-note"
                            v-model="assignmentForm.note"
                            maxlength="2000"
                            rows="3"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="assignmentForm.errors.note" />
                        <button
                            :disabled="assignmentForm.processing || request.assignment_candidates.length === 0"
                            class="w-fit rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            {{ assignmentForm.processing ? 'Assigning…' : 'Save assignment' }}
                        </button>
                    </form>
                </section>

                <section v-if="request.can_transition" class="page-card p-5">
                    <h2 class="font-semibold">Update status</h2>
                    <form class="mt-4 grid gap-3" @submit.prevent="updateStatus">
                        <label for="next-status" class="text-sm font-medium">New status</label>
                        <select
                            id="next-status"
                            v-model="transitionForm.status"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option v-for="nextStatus in request.available_transitions" :key="nextStatus" :value="nextStatus">
                                {{ nextStatus.replaceAll('_', ' ') }}
                            </option>
                        </select>
                        <InputError :message="transitionForm.errors.status" />
                        <label for="transition-note" class="text-sm font-medium">
                            Update note
                            <span
                                v-if="
                                    transitionForm.status === 'resolved' || (request.status === 'resolved' && transitionForm.status === 'in_progress')
                                "
                            >
                                (required)
                            </span>
                            <span v-else>(optional)</span>
                        </label>
                        <textarea
                            id="transition-note"
                            v-model="transitionForm.note"
                            :required="
                                transitionForm.status === 'resolved' || (request.status === 'resolved' && transitionForm.status === 'in_progress')
                            "
                            minlength="10"
                            maxlength="2000"
                            rows="3"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="transitionForm.errors.note" />
                        <button
                            :disabled="transitionForm.processing"
                            class="w-fit rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            Save status
                        </button>
                    </form>
                </section>

                <section v-if="request.can_reject" class="page-card p-5">
                    <h2 class="font-semibold">Reject request</h2>
                    <form class="mt-4 grid gap-3" @submit.prevent="rejectRequest">
                        <label for="rejection-reason" class="text-sm font-medium">Reason (10–2000 characters)</label>
                        <textarea
                            id="rejection-reason"
                            v-model="rejectForm.reason"
                            required
                            minlength="10"
                            maxlength="2000"
                            rows="3"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="rejectForm.errors.reason" />
                        <button
                            :disabled="rejectForm.processing"
                            class="w-fit rounded-md border border-destructive px-4 py-2 text-sm text-destructive disabled:opacity-50"
                        >
                            Reject request
                        </button>
                    </form>
                </section>

                <section v-if="request.can_close" class="page-card p-5">
                    <h2 class="font-semibold">Close request</h2>
                    <p class="mt-2 text-sm text-muted-foreground">Close this request after the work is complete.</p>
                    <button
                        :disabled="closeForm.processing"
                        class="mt-3 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        @click="closeRequest"
                    >
                        {{ closeForm.processing ? 'Closing…' : 'Close request' }}
                    </button>
                </section>

                <section v-if="request.can_reopen" class="page-card p-5">
                    <h2 class="font-semibold">Reopen request</h2>
                    <form class="mt-4 grid gap-3" @submit.prevent="reopenRequest">
                        <label for="reopen-note" class="text-sm font-medium">Reason for reopening (10–2000 characters)</label>
                        <textarea
                            id="reopen-note"
                            v-model="reopenForm.note"
                            required
                            minlength="10"
                            maxlength="2000"
                            rows="3"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="reopenForm.errors.note" />
                        <button
                            :disabled="reopenForm.processing"
                            class="w-fit rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            Reopen request
                        </button>
                    </form>
                </section>

                <section v-if="request.can_feedback || request.feedback" class="page-card p-5">
                    <h2 class="font-semibold">Requester feedback</h2>
                    <div v-if="request.feedback" class="mt-3">
                        <p class="text-sm font-medium">Rating: {{ request.feedback.rating }} / 5</p>
                        <p v-if="request.feedback.comment" class="mt-2 whitespace-pre-wrap text-sm text-muted-foreground">
                            {{ request.feedback.comment }}
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">Feedback submitted {{ displayDate(request.feedback.created_at) }}</p>
                    </div>
                    <form v-else class="mt-4 grid gap-3" @submit.prevent="submitFeedback">
                        <label for="feedback-rating" class="text-sm font-medium">Rating</label>
                        <select
                            id="feedback-rating"
                            v-model.number="feedbackForm.rating"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option v-for="rating in [5, 4, 3, 2, 1]" :key="rating" :value="rating">{{ rating }} / 5</option>
                        </select>
                        <InputError :message="feedbackForm.errors.rating" />
                        <label for="feedback-comment" class="text-sm font-medium">Comment (optional)</label>
                        <textarea
                            id="feedback-comment"
                            v-model="feedbackForm.comment"
                            maxlength="2000"
                            rows="3"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="feedbackForm.errors.comment" />
                        <button
                            :disabled="feedbackForm.processing"
                            class="w-fit rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            Submit feedback
                        </button>
                    </form>
                </section>

                <section v-if="request.can_cancel" class="page-card border-destructive/40 p-5">
                    <h2 class="font-semibold">Cancel request</h2>
                    <p class="mt-2 text-sm text-muted-foreground">This is available while the request is pending or assigned.</p>
                    <InputError :message="cancelError" />
                    <button
                        class="mt-3 rounded-md border border-destructive px-4 py-2 text-sm text-destructive disabled:opacity-50"
                        @click="cancelRequest"
                    >
                        Cancel request
                    </button>
                </section>

                <section v-if="request.can_edit" class="page-card p-5">
                    <h2 class="font-semibold">Edit pending request</h2>
                    <form class="mt-4 flex flex-col gap-4" @submit.prevent="update">
                        <div class="grid gap-2">
                            <label for="title" class="text-sm font-medium">Title</label>
                            <input
                                id="title"
                                v-model="editForm.title"
                                maxlength="150"
                                required
                                class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                            />
                            <InputError :message="editForm.errors.title" />
                        </div>
                        <div class="grid gap-2">
                            <label for="description" class="text-sm font-medium">Description</label>
                            <textarea
                                id="description"
                                v-model="editForm.description"
                                maxlength="3000"
                                required
                                rows="4"
                                class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                            <InputError :message="editForm.errors.description" />
                        </div>
                        <div class="grid gap-2">
                            <label for="location_id" class="text-sm font-medium">Location</label>
                            <select
                                id="location_id"
                                v-model="editForm.location_id"
                                class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="">No location</option>
                                <option v-for="location in locations" :key="location.id" :value="String(location.id)">{{ location.name }}</option>
                            </select>
                            <InputError :message="editForm.errors.location_id" />
                        </div>
                        <div class="grid gap-2">
                            <label for="location_detail" class="text-sm font-medium">Location details</label>
                            <input
                                id="location_detail"
                                v-model="editForm.location_detail"
                                maxlength="150"
                                class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                            />
                            <InputError :message="editForm.errors.location_detail" />
                        </div>
                        <button
                            :disabled="editForm.processing"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            Save changes
                        </button>
                    </form>
                </section>

                <Link :href="route('requests.index')" class="text-sm text-primary underline-offset-4 hover:underline">Back to requests</Link>
            </aside>
        </main>
    </AppLayout>
</template>
