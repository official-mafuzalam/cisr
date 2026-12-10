<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="flex flex-col gap-6 p-4 md:p-6">
            <header>
                <h1 class="text-2xl font-semibold">Campus Lost & Found</h1>
                <p class="mt-1 text-sm text-muted-foreground">Browse campus item reports or publish a lost or found item.</p>
            </header>
            <div class="flex flex-wrap gap-3">
                <Link :href="route('lost-found.index')" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                    Browse reports
                </Link>
                <Link :href="route('lost-found.create')" class="rounded-md border px-4 py-2 text-sm"> Report an item </Link>
            </div>
        </main>
    </AppLayout>
</template>
