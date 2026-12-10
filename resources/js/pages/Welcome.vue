<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ClipboardCheck, ClipboardList, MessagesSquare, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const isSignedIn = computed(() => page.props.auth.user !== null);
</script>

<template>
    <Head title="Campus Issue & Service Request System" />

    <div class="min-h-screen bg-background text-foreground">
        <header class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-5 md:px-8">
            <Link :href="route('home')" aria-label="Campus Issue & Service Request System home">
                <AppLogo />
            </Link>
            <nav class="flex items-center gap-2 sm:gap-3" aria-label="Account navigation">
                <Link
                    v-if="isSignedIn"
                    :href="route('requests.index')"
                    class="rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold shadow-sm hover:bg-muted"
                >
                    View requests
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="whitespace-nowrap rounded-xl px-3 py-2.5 text-sm font-semibold text-muted-foreground hover:text-foreground"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="route('register')"
                        class="whitespace-nowrap rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
                    >
                        <span class="sm:hidden">Join</span>
                        <span class="hidden sm:inline">Create account</span>
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto grid w-full max-w-7xl gap-12 px-4 pb-14 pt-6 md:px-8 md:pb-20 md:pt-10">
            <section
                class="campus-hero relative grid gap-10 overflow-hidden rounded-3xl p-6 text-white shadow-xl md:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)] md:p-12"
            >
                <div class="relative z-10 flex flex-col items-start justify-center">
                    <p
                        class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider"
                    >
                        <ShieldCheck class="size-4 text-amber-200" aria-hidden="true" />
                        For our university community
                    </p>
                    <h1 class="max-w-3xl font-serif text-3xl font-semibold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                        Campus support, all in one place.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg">
                        Report campus issues and request services, then follow progress with the teams responsible for helping.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link
                            v-if="isSignedIn"
                            :href="route('requests.create')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-900 shadow-sm hover:bg-white/90"
                        >
                            Submit a request <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                        <Link
                            v-if="isSignedIn"
                            :href="route('requests.index')"
                            class="rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-semibold hover:bg-white/15"
                        >
                            Track requests
                        </Link>
                        <Link
                            v-else
                            :href="route('register')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-900 shadow-sm hover:bg-white/90"
                        >
                            Get started <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                    </div>
                </div>

                <div class="relative z-10 flex min-h-64 items-center justify-center">
                    <div class="absolute size-64 rounded-full border border-white/15 sm:size-80" />
                    <div class="absolute size-48 rounded-full border border-white/15 sm:size-64" />
                    <div class="relative w-full max-w-sm rounded-2xl border border-white/15 bg-white/10 p-6 text-white shadow-2xl backdrop-blur">
                        <span class="flex size-12 items-center justify-center rounded-xl bg-amber-200 text-slate-900">
                            <ClipboardList class="size-6" aria-hidden="true" />
                        </span>
                        <p class="mt-5 text-lg font-semibold">A clear route to campus support</p>
                        <p class="mt-2 text-sm leading-6 text-white/75">
                            Share the details, location, and category so the right campus team can review your request.
                        </p>
                        <div class="mt-5 flex items-center gap-2 border-t border-white/15 pt-4 text-xs text-white/75">
                            <ClipboardCheck class="size-4 text-amber-200" aria-hidden="true" />
                            Follow updates from your request list
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid gap-8 md:grid-cols-[0.8fr_1.2fr] md:items-center">
                <div>
                    <p class="page-eyebrow">Designed for campus coordination</p>
                    <h2 class="mt-2 font-serif text-3xl font-semibold tracking-tight">From reporting to response.</h2>
                    <p class="mt-3 max-w-lg text-sm leading-6 text-muted-foreground">
                        A shared workspace helps requesters and campus support teams keep the important details and updates together.
                    </p>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <article class="page-card p-4">
                        <span class="text-xs font-bold tracking-widest text-primary">01</span>
                        <h3 class="mt-3 font-semibold">Describe the need</h3>
                        <p class="mt-2 text-sm leading-5 text-muted-foreground">Choose a request type and provide the relevant details.</p>
                    </article>
                    <article class="page-card p-4">
                        <span class="text-xs font-bold tracking-widest text-primary">02</span>
                        <h3 class="mt-3 font-semibold">Reach the right team</h3>
                        <p class="mt-2 text-sm leading-5 text-muted-foreground">Categories and departments help route campus work.</p>
                    </article>
                    <article class="page-card p-4">
                        <span class="text-xs font-bold tracking-widest text-primary">03</span>
                        <h3 class="mt-3 font-semibold">Stay up to date</h3>
                        <p class="mt-2 text-sm leading-5 text-muted-foreground">Review request status and conversations in one place.</p>
                    </article>
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-2">
                <article class="page-card flex items-start gap-4 p-5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <ClipboardList class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h3 class="font-semibold">For requesters</h3>
                        <p class="mt-1 text-sm leading-6 text-muted-foreground">
                            Submit campus issues or service requests and review their progress.
                        </p>
                    </div>
                </article>
                <article class="page-card flex items-start gap-4 p-5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                        <MessagesSquare class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h3 class="font-semibold">For support teams</h3>
                        <p class="mt-1 text-sm leading-6 text-muted-foreground">
                            Handlers and supervisors can coordinate assigned work and communicate with requesters.
                        </p>
                    </div>
                </article>
            </section>

            <footer class="flex flex-col gap-3 border-t pt-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                <span>Campus Issue &amp; Service Request System · University community</span>
                <span class="inline-flex items-center gap-2">
                    <ShieldCheck class="size-4" aria-hidden="true" /> Sign in with your university account
                </span>
            </footer>
        </main>
    </div>
</template>
