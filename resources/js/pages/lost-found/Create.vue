<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Option {
    value: string;
    label: string;
}

interface ExistingReport {
    id: number;
    type: string;
    title: string;
    description: string;
    category: string;
    occurred_on: string;
    location: string;
}

const props = defineProps<{
    report: ExistingReport | null;
    types: Option[];
    categories: Option[];
}>();

const editing = computed(() => props.report !== null);
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Lost & Found', href: '/lost-found' },
    { title: editing.value ? 'Edit report' : 'Report an item', href: editing.value ? `/lost-found/${props.report?.id}/edit` : '/lost-found/create' },
];

const form = useForm({
    type: props.report?.type ?? 'lost',
    title: props.report?.title ?? '',
    description: props.report?.description ?? '',
    category: props.report?.category ?? 'other',
    occurred_on: props.report?.occurred_on ?? '',
    location: props.report?.location ?? '',
    photo: null as File | null,
});

const selectPhoto = (event: Event) => {
    form.photo = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    if (props.report) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('lost-found.update', { itemReport: props.report.id }), {
            forceFormData: true,
        });

        return;
    }

    form.post(route('lost-found.store'), { forceFormData: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="editing ? 'Edit item report' : 'Report an item'" />

        <main class="page-shell">
            <PageHeading
                :eyebrow="editing ? 'Update your listing' : 'Help the campus community'"
                :title="editing ? 'Edit item report' : 'Report a lost or found item'"
                description="Report details and your contact information are visible to signed-in university users."
            />

            <form class="page-card grid min-w-0 gap-5 p-5 md:grid-cols-2 md:p-7" @submit.prevent="submit">
                <div class="grid min-w-0 gap-2">
                    <label for="type" class="text-sm font-medium">Report type</label>
                    <select
                        id="type"
                        v-model="form.type"
                        required
                        :disabled="editing"
                        class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                    >
                        <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }} item</option>
                    </select>
                    <InputError :message="form.errors.type" />
                </div>

                <div class="grid min-w-0 gap-2">
                    <label for="title" class="text-sm font-medium">Item name</label>
                    <input
                        id="title"
                        v-model="form.title"
                        required
                        minlength="3"
                        maxlength="120"
                        class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                        placeholder="e.g. Black water bottle"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid min-w-0 gap-2">
                    <label for="category" class="text-sm font-medium">Category</label>
                    <select
                        id="category"
                        v-model="form.category"
                        required
                        class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                    >
                        <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                    </select>
                    <InputError :message="form.errors.category" />
                </div>

                <div class="grid min-w-0 gap-2">
                    <label for="occurred_on" class="text-sm font-medium">Date lost or found</label>
                    <input
                        id="occurred_on"
                        v-model="form.occurred_on"
                        type="date"
                        required
                        class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                    />
                    <InputError :message="form.errors.occurred_on" />
                </div>

                <div class="grid gap-2 md:col-span-2">
                    <label for="description" class="text-sm font-medium">Description</label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        required
                        minlength="10"
                        maxlength="3000"
                        rows="5"
                        class="min-h-32 w-full rounded-xl border border-input bg-background px-3 py-2.5 text-sm leading-6"
                        placeholder="Describe the item. For found items, keep a unique identifying detail private so the owner can prove it in person."
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid min-w-0 gap-2">
                    <label for="location" class="text-sm font-medium">Campus location</label>
                    <input
                        id="location"
                        v-model="form.location"
                        required
                        minlength="2"
                        maxlength="150"
                        class="h-11 w-full min-w-0 rounded-xl border border-input bg-background px-3 text-sm"
                        placeholder="Building, floor, room, or nearby landmark"
                    />
                    <InputError :message="form.errors.location" />
                </div>

                <div class="grid min-w-0 gap-2">
                    <label for="photo" class="text-sm font-medium">Item photo (optional; JPG or PNG, max 5 MB)</label>
                    <input
                        id="photo"
                        type="file"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        class="w-full min-w-0 rounded-xl border border-dashed border-input bg-muted/40 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:font-semibold file:text-primary-foreground"
                        @change="selectPhoto"
                    />
                    <InputError :message="form.errors.photo" />
                </div>

                <p class="rounded-xl border border-amber-500/25 bg-amber-500/10 p-4 text-sm leading-6 text-muted-foreground md:col-span-2">
                    Your account email and phone number are shown with the report. Never post passwords, ID documents, or private identifying details.
                </p>

                <footer class="flex flex-wrap justify-end gap-3 md:col-span-2">
                    <Link
                        :href="report ? route('lost-found.show', { itemReport: report.id }) : route('lost-found.index')"
                        class="rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-medium hover:bg-muted"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : editing ? 'Save changes' : 'Publish report' }}
                    </button>
                </footer>
            </form>
        </main>
    </AppLayout>
</template>
