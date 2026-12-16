<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import FloatLabel from 'primevue/floatlabel';
import InputText from 'primevue/inputtext';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () =>
    form.post('/api/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Nova senha" />

    <main class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-lg">
            <h1 class="mb-6 font-display text-2xl font-bold">Nova senha</h1>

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
                            fluid
                        />
                        <label for="email">E-mail</label>
                    </FloatLabel>
                    <p v-if="form.errors.email" class="mt-1 text-sm text-terra">{{ form.errors.email }}</p>
                </div>

                <div>
                    <FloatLabel variant="on">
                        <InputText
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            :invalid="Boolean(form.errors.password)"
                            required
                            fluid
                        />
                        <label for="password">Nova senha</label>
                    </FloatLabel>
                    <p v-if="form.errors.password" class="mt-1 text-sm text-terra">{{ form.errors.password }}</p>
                </div>

                <div>
                    <FloatLabel variant="on">
                        <InputText
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            :invalid="Boolean(form.errors.password_confirmation)"
                            required
                            fluid
                        />
                        <label for="password_confirmation">Confirmar senha</label>
                    </FloatLabel>
                    <p v-if="form.errors.password_confirmation" class="mt-1 text-sm text-terra">{{ form.errors.password_confirmation }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full cursor-pointer rounded-lg bg-azul py-2.5 font-semibold text-white hover:bg-noite disabled:opacity-60"
                >
                    Salvar senha
                </button>
            </form>

            <Link href="/login" class="mt-6 block text-center text-sm font-medium text-azul hover:underline">
                Voltar para o login
            </Link>
        </div>
    </main>
</template>
