<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, MapPin, PackageSearch, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const isSignedIn = computed(() => page.props.auth.user !== null);
</script>

<template>
    <Head title="Campus Lost & Found" />

    <div class="min-h-screen bg-background text-foreground">
        <header class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-5 md:px-8">
            <Link :href="route('home')" aria-label="Campus Lost & Found home">
                <AppLogo />
            </Link>
            <nav class="flex items-center gap-2 sm:gap-3" aria-label="Account navigation">
                <Link
                    v-if="isSignedIn"
                    :href="route('lost-found.index')"
                    class="rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold shadow-sm hover:bg-muted"
                >
                    Browse items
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
                        <span class="hidden sm:inline">Join campus</span>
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
                        <BadgeCheck class="size-4 text-amber-200" aria-hidden="true" />
                        For our university community
                    </p>
                    <h1 class="max-w-3xl font-serif text-3xl font-semibold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                        Lost something? Let’s help it find its way back.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-white/75 md:text-lg">
                        One place to report lost belongings, share found items, and reconnect with people across campus.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link
                            v-if="isSignedIn"
                            :href="route('lost-found.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-900 shadow-sm hover:bg-white/90"
                        >
                            Browse item reports <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                        <Link
                            v-if="isSignedIn"
                            :href="route('lost-found.create')"
                            class="rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-semibold hover:bg-white/15"
                        >
                            Report an item
                        </Link>
                        <Link
                            v-else
                            :href="route('register')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-900 shadow-sm hover:bg-white/90"
                        >
                            Join and browse <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                    </div>
                    <p class="mt-6 max-w-xl text-xs leading-5 text-white/65">
                        Browse and contact reporters after signing in. Keep unique identifying details private until you meet.
                    </p>
                </div>

                <div class="relative z-10 flex min-h-64 items-center justify-center">
                    <div class="absolute size-64 rounded-full border border-white/15 sm:size-80" />
                    <div class="absolute size-48 rounded-full border border-white/15 sm:size-64" />
                    <div class="relative w-full max-w-sm rotate-2 rounded-2xl border border-slate-200 bg-white p-5 text-slate-900 shadow-2xl">
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex size-12 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                                <PackageSearch class="size-6" aria-hidden="true" />
                            </span>
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">FOUND ON CAMPUS</span>
                        </div>
                        <p class="mt-5 text-lg font-semibold">A familiar face can help</p>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Share a clear description and the place it was found.</p>
                        <div class="mt-5 flex items-center gap-2 border-t border-slate-200 pt-4 text-xs text-slate-600">
                            <MapPin class="size-4 text-primary" aria-hidden="true" />
                            Main library · Today
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid gap-8 md:grid-cols-[0.8fr_1.2fr] md:items-center">
                <div>
                    <p class="page-eyebrow">A simple way to help</p>
                    <h2 class="mt-2 font-serif text-3xl font-semibold tracking-tight">Together, the campus can close the loop.</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <article class="page-card p-4">
                        <span class="text-xs font-bold tracking-widest text-primary">01</span>
                        <h3 class="mt-3 font-semibold">Search or report</h3>
                        <p class="mt-2 text-sm leading-5 text-muted-foreground">Browse listings or add an item you lost or found.</p>
                    </article>
                    <article class="page-card p-4">
                        <span class="text-xs font-bold tracking-widest text-primary">02</span>
                        <h3 class="mt-3 font-semibold">Connect securely</h3>
                        <p class="mt-2 text-sm leading-5 text-muted-foreground">Contact details are shared within the verified community.</p>
                    </article>
                    <article class="page-card p-4">
                        <span class="text-xs font-bold tracking-widest text-primary">03</span>
                        <h3 class="mt-3 font-semibold">Meet and verify</h3>
                        <p class="mt-2 text-sm leading-5 text-muted-foreground">Confirm ownership in person in a public campus place.</p>
                    </article>
                </div>
            </section>

            <footer class="flex flex-col gap-3 border-t pt-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                <span>Campus Lost &amp; Found · University community</span>
                <span class="inline-flex items-center gap-2"
                    ><ShieldCheck class="size-4" aria-hidden="true" /> Never share passwords or ID documents.</span
                >
            </footer>
        </main>
    </div>
</template>
