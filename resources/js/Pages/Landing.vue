<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Início" />

    <div class="flex min-h-screen flex-col">
        <header class="relative z-10 flex items-center justify-between bg-white px-6 py-4 shadow-md">
            <div class="flex items-center gap-3">
                <span class="size-9 rounded-full bg-azul" aria-hidden="true"></span>
                <span class="text-xl font-black">Projeto Dreams</span>
            </div>

            <Link href="/login" class="rounded-lg bg-azul px-5 py-2.5 font-semibold text-white hover:bg-noite">
                Entrar
            </Link>
        </header>

        <main class="flex-1 bg-gelo"></main>
    </div>
</template>
