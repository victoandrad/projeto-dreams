<script setup>
import { Head } from '@inertiajs/vue3';
import PageHeader from '../Components/PageHeader.vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });
</script>

<template>
    <Head title="Dashboard" />

    <PageHeader title="Dashboard" />
</template>
