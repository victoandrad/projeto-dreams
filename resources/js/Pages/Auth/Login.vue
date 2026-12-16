<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Checkbox from 'primevue/checkbox';
import FloatLabel from 'primevue/floatlabel';
import InputText from 'primevue/inputtext';

defineProps({
    status: { type: String, default: null },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => form.post('/api/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Entrar" />

    <main class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-lg">
            <h1 class="mb-6 font-display text-2xl font-bold">Entrar</h1>

            <p v-if="status" role="status" class="mb-4 rounded-lg bg-farol p-3 text-sm">{{ status }}</p>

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

                <div>
                    <FloatLabel variant="on">
                        <InputText
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            :invalid="Boolean(form.errors.password)"
                            required
                            fluid
                        />
                        <label for="password">Senha</label>
                    </FloatLabel>
                    <p v-if="form.errors.password" class="mt-1 text-sm text-terra">{{ form.errors.password }}</p>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <Checkbox v-model="form.remember" input-id="remember" binary />
                        <label for="remember" class="text-sm">Manter conectado</label>
                    </div>
                    <Link href="/forgot-password" class="text-sm font-medium text-azul hover:underline">
                        Esqueci minha senha
                    </Link>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full cursor-pointer rounded-lg bg-azul py-2.5 font-semibold text-white hover:bg-noite disabled:opacity-60"
                >
                    Entrar
                </button>
            </form>

            <div class="my-6 flex items-center gap-3 text-sm">
                <span class="h-px flex-1 bg-farol"></span>
                ou
                <span class="h-px flex-1 bg-farol"></span>
            </div>

            <div class="space-y-3">
                <Link href="/api/auth/google" class="flex items-center justify-center gap-2 rounded-lg border border-farol py-2.5 font-medium hover:bg-gelo">
                    <i class="pi pi-google" aria-hidden="true"></i>
                    Entrar com Google
                </Link>
                <Link href="/api/auth/microsoft" class="flex items-center justify-center gap-2 rounded-lg border border-farol py-2.5 font-medium hover:bg-gelo">
                    <i class="pi pi-microsoft" aria-hidden="true"></i>
                    Entrar com Microsoft
                </Link>
            </div>
        </div>
    </main>
</template>
