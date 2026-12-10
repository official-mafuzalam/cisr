<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="campus-auth-screen">
        <div class="mx-auto flex min-h-[calc(100vh-3rem)] max-w-7xl flex-col">
            <header class="flex items-center justify-between gap-4">
                <Link :href="route('home')" aria-label="Campus Issue & Service Request System home">
                    <AppLogo />
                </Link>
                <Link :href="route('home')" class="whitespace-nowrap text-sm font-medium text-muted-foreground hover:text-foreground"
                    >Campus home</Link
                >
            </header>

            <main class="mx-auto grid w-full flex-1 items-center gap-8 py-10 lg:grid-cols-[minmax(0,1fr)_minmax(24rem,28rem)] lg:py-14">
                <aside class="campus-auth-aside relative hidden overflow-hidden rounded-3xl p-10 text-white shadow-xl lg:block">
                    <div class="relative z-10 max-w-xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200">Campus Issue &amp; Service Request System</p>
                        <h2 class="mt-5 font-serif text-4xl font-semibold leading-tight xl:text-5xl">
                            A clearer path from campus issue to resolution.
                        </h2>
                        <p class="mt-5 max-w-lg text-base leading-7 text-white/75">
                            Submit a request, follow its progress, and stay connected with the campus team handling it.
                        </p>
                    </div>
                    <div class="relative z-10 mt-12 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                            <p class="text-sm font-semibold">One campus workspace</p>
                            <p class="mt-1 text-xs leading-5 text-white/70">Use your university account to access campus support.</p>
                        </div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                            <p class="text-sm font-semibold">Stay informed</p>
                            <p class="mt-1 text-xs leading-5 text-white/70">Review request updates and communicate in one place.</p>
                        </div>
                    </div>
                    <div class="pointer-events-none absolute -bottom-24 -right-20 size-80 rounded-full border border-white/10" />
                    <div class="pointer-events-none absolute -bottom-12 -right-8 size-56 rounded-full border border-white/10" />
                </aside>

                <section class="campus-auth-card mx-auto w-full max-w-lg">
                    <p class="page-eyebrow">Campus support account</p>
                    <div class="mb-6 mt-2 space-y-2">
                        <h1 class="font-serif text-3xl font-semibold tracking-tight">{{ title }}</h1>
                        <p class="text-sm leading-6 text-muted-foreground">{{ description }}</p>
                    </div>
                    <slot />
                    <p class="mt-6 border-t pt-4 text-xs leading-5 text-muted-foreground">
                        Keep your account details current so campus teams can follow up on your requests.
                    </p>
                </section>
            </main>

            <footer class="py-4 text-center text-xs text-muted-foreground">
                Campus Issue &amp; Service Request System · Campus support, made clearer
            </footer>
        </div>
    </div>
</template>
