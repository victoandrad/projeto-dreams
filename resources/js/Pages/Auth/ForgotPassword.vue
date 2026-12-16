<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import FloatLabel from 'primevue/floatlabel';
import InputText from 'primevue/inputtext';

defineProps({
    status: { type: String, default: null },
});

const form = useForm({ email: '' });

const submit = () => form.post('/api/forgot-password');
</script>

<template>
    <Head title="Recuperar senha" />

    <main class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-lg">
            <h1 class="mb-6 font-display text-2xl font-bold">Recuperar senha</h1>

            <p v-if="status" role="status" class="mb-4 rounded-lg bg-farol p-3 text-sm">{{ status }}</p>
            <p class="mb-4 text-sm">Informe seu e-mail para receber o link de redefinição de senha.</p>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <FloatLabel variant="on">
                        <InputText
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="username"
                            :invalid="Boolean(form.errors.email)"
                            required
                            autofocus
                            fluid
                        />
                        <label for="email">E-mail</label>
                    </FloatLabel>
                    <p v-if="form.errors.email" class="mt-1 text-sm text-terra">{{ form.errors.email }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full cursor-pointer rounded-lg bg-azul py-2.5 font-semibold text-white hover:bg-noite disabled:opacity-60"
                >
                    Enviar link
                </button>
            </form>

            <Link href="/login" class="mt-6 block text-center text-sm font-medium text-azul hover:underline">
                Voltar para o login
            </Link>
        </div>
    </main>
</template>
