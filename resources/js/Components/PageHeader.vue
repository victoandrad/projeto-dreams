<script setup>
defineProps({
    title: { type: String, required: true },
});
</script>

<template>
    <!--
        Fica preso no topo do container do AppLayout durante a rolagem.
        As margens e o "top" negativos anulam o padding dele, para o conteúdo não aparecer na fresta.
    -->
    <div class="sticky -top-2 z-10 -mx-2 -mt-2 mb-0 bg-white px-2 pt-2 pb-2 md:-top-3 md:-mx-3 md:-mt-3 md:px-3 md:pt-3">
        <h1 class="font-display text-xl font-bold">{{ title }}</h1>
    </div>
</template>
