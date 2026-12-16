<script setup>
import { router } from '@inertiajs/vue3';
import Toast from 'primevue/toast';
import { onBeforeUnmount, onMounted } from 'vue';
import { useNotify } from '../Composables/useNotify';

// Fica na raiz da aplicação, fora das páginas: o aviso continua na tela durante a navegação.
const props = defineProps({
    initialFlash: { type: Object, default: null },
});

const notify = useNotify();
const show = (flash) => Object.entries(flash ?? {}).forEach(([type, message]) => message && notify[type]?.(message));

let stopListening;
onMounted(() => {
    show(props.initialFlash);
    // "success" só dispara em respostas do servidor, então voltar no histórico não repete o aviso.
    stopListening = router.on('success', (event) => show(event.detail.page.props.flash));
});
onBeforeUnmount(() => stopListening?.());
</script>

<template>
    <Toast :breakpoints="{ '640px': { width: 'calc(100vw - 1.5rem)', right: '0.75rem' } }" />
</template>
