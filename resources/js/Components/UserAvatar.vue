<script setup>
import { computed } from 'vue';

const props = defineProps({
    user: { type: Object, default: null },
});

const initials = computed(() =>
    (props.user?.name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join(''),
);
</script>

<template>
    <span class="flex shrink-0 items-center justify-center overflow-hidden rounded-full font-semibold text-azul">
        <img v-if="user?.photo_url" :src="user.photo_url" alt="" class="size-full object-cover" />
        <template v-else>{{ initials }}</template>
    </span>
</template>
