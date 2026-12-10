<script setup lang="ts">
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<SharedData>();
const isSignedIn = computed(() => page.props.auth.user !== null);
</script>

<template>
    <Head title="Campus Lost & Found" />

    <main class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 p-5">
            <Link :href="route('home')" class="font-semibold">Campus Lost &amp; Found</Link>
            <nav class="flex gap-3">
                <Link
                    v-if="isSignedIn"
                    :href="route('lost-found.index')"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                >
                    Browse items
                </Link>
                <template v-else>
                    <Link :href="route('login')" class="rounded-md border px-4 py-2 text-sm">Log in</Link>
                    <Link :href="route('register')" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                        Register
                    </Link>
                </template>
            </nav>
        </header>

        <section class="mx-auto flex w-full max-w-6xl flex-1 items-center px-5 py-16">
            <div class="max-w-2xl">
                <p class="mb-3 text-sm font-medium text-primary">University community</p>
                <h1 class="text-4xl font-bold tracking-tight sm:text-6xl">Lost something? Found something?</h1>
                <p class="mt-5 max-w-xl text-lg text-muted-foreground">
                    Report lost and found items around campus. Browse reports, contact the finder, and verify ownership face-to-face before an item is
                    returned.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        v-if="isSignedIn"
                        :href="route('lost-found.index')"
                        class="rounded-md bg-primary px-5 py-3 text-sm font-medium text-primary-foreground"
                    >
                        Browse item reports
                    </Link>
                    <Link v-if="isSignedIn" :href="route('lost-found.create')" class="rounded-md border px-5 py-3 text-sm font-medium">
                        Report an item
                    </Link>
                    <Link v-else :href="route('register')" class="rounded-md bg-primary px-5 py-3 text-sm font-medium text-primary-foreground">
                        Join and browse
                    </Link>
                </div>
                <p class="mt-6 text-sm text-muted-foreground">
                    Item reports and reporter contact details are visible to signed-in users. Never publish private identifying details.
                </p>
            </div>
        </section>
    </main>
</template>
