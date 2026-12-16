<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Painel" />

    <header class="flex items-center justify-between p-6">
        <h1 class="font-display text-2xl font-bold">Painel</h1>
        <Link href="/api/logout" method="post" as="button" class="cursor-pointer rounded-lg bg-azul px-5 py-2.5 font-semibold text-white hover:bg-noite">
            Sair
        </Link>
    </header>
</template>
