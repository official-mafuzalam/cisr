<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

interface CategoryOption {
    id: number;
    name: string;
    type: 'issue' | 'service' | 'both';
    default_priority: string;
    department: { id: number; name: string };
}

interface LocationOption {
    id: number;
    name: string;
    parent_id: number | null;
}

const props = defineProps<{
    categories: CategoryOption[];
    locations: LocationOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Requests', href: '/requests' },
    { title: 'New request', href: '/requests/create' },
];

const form = useForm({
    type: 'issue' as 'issue' | 'service',
    category_id: '',
    location_id: '',
    location_detail: '',
    title: '',
    description: '',
    attachments: [] as File[],
});

const availableCategories = computed(() => props.categories.filter((category) => category.type === form.type || category.type === 'both'));
const selectedCategory = computed(() => props.categories.find((category) => category.id === Number(form.category_id)));

watch(
    () => form.type,
    () => {
        form.category_id = '';
    },
);

const selectFiles = (event: Event) => {
    const input = event.target as HTMLInputElement;
    form.attachments = Array.from(input.files ?? []);
};

const submit = () => {
    form.post(route('requests.store'), { forceFormData: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="New request" />

        <main class="page-shell page-shell--narrow">
            <PageHeading
                eyebrow="Campus services"
                title="Submit a campus request"
                description="Provide enough detail for the right support team to respond."
            />

            <form class="page-card flex flex-col gap-5 p-5 md:p-7" @submit.prevent="submit">
                <div class="grid gap-2">
                    <label for="type" class="text-sm font-medium">Request type</label>
                    <select id="type" v-model="form.type" class="h-11 rounded-xl border border-input bg-background px-3 text-sm">
                        <option value="issue">Campus issue</option>
                        <option value="service">Service request</option>
                    </select>
                    <InputError :message="form.errors.type" />
                </div>

                <div class="grid gap-2">
                    <label for="category_id" class="text-sm font-medium">Category</label>
                    <select
                        id="category_id"
                        v-model="form.category_id"
                        required
                        class="h-11 rounded-xl border border-input bg-background px-3 text-sm"
                    >
                        <option value="" disabled>Select a category</option>
                        <option v-for="category in availableCategories" :key="category.id" :value="String(category.id)">
                            {{ category.name }} — {{ category.department.name }}
                        </option>
                    </select>
                    <p v-if="selectedCategory" class="text-xs text-muted-foreground">Default priority: {{ selectedCategory.default_priority }}</p>
                    <InputError :message="form.errors.category_id" />
                </div>

                <div class="grid gap-2">
                    <label for="location_id" class="text-sm font-medium">Location (optional)</label>
                    <select id="location_id" v-model="form.location_id" class="h-11 rounded-xl border border-input bg-background px-3 text-sm">
                        <option value="">Select a location</option>
                        <option v-for="location in locations" :key="location.id" :value="String(location.id)">{{ location.name }}</option>
                    </select>
                    <InputError :message="form.errors.location_id" />
                </div>

                <div class="grid gap-2">
                    <label for="location_detail" class="text-sm font-medium">More location details</label>
                    <input
                        id="location_detail"
                        v-model="form.location_detail"
                        maxlength="150"
                        class="h-11 rounded-xl border border-input bg-background px-3 text-sm"
                        placeholder="Building, floor, room, or nearby landmark"
                    />
                    <InputError :message="form.errors.location_detail" />
                </div>

                <div class="grid gap-2">
                    <label for="title" class="text-sm font-medium">Title</label>
                    <input
                        id="title"
                        v-model="form.title"
                        required
                        minlength="5"
                        maxlength="150"
                        class="h-11 rounded-xl border border-input bg-background px-3 text-sm"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-2">
                    <label for="description" class="text-sm font-medium">Description</label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        required
                        minlength="10"
                        maxlength="3000"
                        rows="5"
                        class="min-h-32 rounded-xl border border-input bg-background px-3 py-2.5 text-sm leading-6"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-2">
                    <label for="attachments" class="text-sm font-medium">Attachments (up to 5; JPG, PNG, PDF; max 5 MB each)</label>
                    <input
                        id="attachments"
                        type="file"
                        multiple
                        accept=".jpg,.jpeg,.png,.pdf"
                        class="rounded-xl border border-dashed border-input bg-muted/40 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:font-semibold file:text-primary-foreground"
                        @change="selectFiles"
                    />
                    <ul v-if="form.attachments.length" class="list-inside list-disc text-sm text-muted-foreground">
                        <li v-for="file in form.attachments" :key="`${file.name}-${file.size}`">{{ file.name }}</li>
                    </ul>
                    <InputError :message="form.errors.attachments" />
                    <InputError
                        v-for="[field, message] in Object.entries(form.errors).filter(([field]) => field.startsWith('attachments.'))"
                        :key="field"
                        :message="message"
                    />
                </div>

                <footer class="flex flex-wrap justify-end gap-3">
                    <Link
                        :href="route('requests.index')"
                        class="rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-medium hover:bg-muted"
                        >Cancel</Link
                    >
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm disabled:opacity-50"
                    >
                        Submit request
                    </button>
                </footer>
            </form>
        </main>
    </AppLayout>
</template>
