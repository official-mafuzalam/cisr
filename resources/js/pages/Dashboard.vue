<script setup lang="ts">
import PageHeading from '@/components/PageHeading.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, MapPin, PackageSearch, ShieldCheck } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];
</script>

<template>
    <Head title="Campus Lost & Found" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="page-shell">
            <PageHeading
                eyebrow="Your campus hub"
                title="Welcome to Campus Lost & Found"
                description="Search campus listings, publish an item report, and coordinate a safe in-person handover."
            />

            <section class="campus-hero grid gap-8 rounded-3xl p-6 text-white shadow-lg md:grid-cols-[minmax(0,1.3fr)_minmax(16rem,0.7fr)] md:p-10">
                <div class="flex flex-col items-start justify-center">
                    <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium">
                        <ShieldCheck class="size-4 text-amber-200" aria-hidden="true" />
                        Built for the university community
                    </p>
                    <h2 class="max-w-2xl font-serif text-3xl font-semibold leading-tight tracking-tight md:text-5xl">
                        A small campus connection can bring a big thing back.
                    </h2>
                    <p class="mt-4 max-w-xl text-sm leading-6 text-white/75 md:text-base">
                        Browse recent lost and found reports or share the details that will help the right person recognize an item.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            :href="route('lost-found.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-sm hover:bg-white/90"
                        >
                            Browse reports
                            <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                        <Link
                            :href="route('lost-found.create')"
                            class="rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/15"
                        >
                            Report an item
                        </Link>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 self-center">
                    <div class="col-span-2 rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                        <PackageSearch class="mb-5 size-7 text-amber-200" aria-hidden="true" />
                        <p class="text-sm font-semibold">One community. Two ways to help.</p>
                        <p class="mt-1 text-xs leading-5 text-white/70">Report what you lost or share what you found on campus.</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <p class="text-2xl font-semibold text-amber-200">01</p>
                        <p class="mt-1 text-xs text-white/75">Search or report</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <MapPin class="mb-1 size-5 text-amber-200" aria-hidden="true" />
                        <p class="text-xs text-white/75">Meet safely on campus</p>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-3">
                <article class="page-card flex flex-col p-5">
                    <span class="mb-4 flex size-11 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <PackageSearch class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="font-semibold">Look through reports</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-muted-foreground">Search by item, category, or campus location.</p>
                    <Link
                        :href="route('lost-found.index')"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline"
                    >
                        Browse listings <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </article>
                <article class="page-card flex flex-col p-5">
                    <span class="mb-4 flex size-11 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <MapPin class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="font-semibold">Share what happened</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-muted-foreground">Add the date and place so the campus community can help.</p>
                    <Link
                        :href="route('lost-found.create')"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline"
                    >
                        Create a report <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </article>
                <article class="page-card flex flex-col p-5">
                    <span class="mb-4 flex size-11 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <ShieldCheck class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="font-semibold">Keep handovers safe</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-muted-foreground">
                        Verify ownership face-to-face. Never upload identity documents or post private identifying details.
                    </p>
                    <span class="mt-4 text-sm font-semibold text-muted-foreground">Meet in a public campus place</span>
                </article>
            </section>
        </main>
    </AppLayout>
</template>
