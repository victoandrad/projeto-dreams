<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import FloatLabel from 'primevue/floatlabel';
import InputText from 'primevue/inputtext';
import { computed, ref } from 'vue';
import UserAvatar from '../../Components/UserAvatar.vue';
import PageHeader from '../../Components/PageHeader.vue';
import AppLayout from '../../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });
defineProps({
    sessions: { type: Array, default: () => [] },
});

const MAX_PHOTO_BYTES = 2 * 1024 * 1024;

const page = usePage();
const user = computed(() => page.props.auth.user);

const fileInput = ref();
const photoForm = useForm({ photo: null });
const sendPhoto = (event) => {
    const [file] = event.target.files;
    event.target.value = '';

    if (!file) {
        return;
    }

    photoForm.clearErrors();

    if (file.size > MAX_PHOTO_BYTES) {
        photoForm.setError('photo', 'A foto pode ter no máximo 2 MB.');

        return;
    }

    photoForm.photo = file;
    photoForm.post('/api/profile/photo', { preserveScroll: true, onFinish: () => photoForm.reset() });
};
const removePhoto = () => router.delete('/api/profile/photo', { preserveScroll: true });

const profileForm = useForm({ name: user.value.name, email: user.value.email, current_password: '' });
const emailChanged = computed(() => profileForm.email !== user.value.email);
const saveProfile = () =>
    profileForm.put('/api/profile', { preserveScroll: true, onSuccess: () => profileForm.reset('current_password') });

const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });
const savePassword = () =>
    passwordForm.put('/api/profile/password', { preserveScroll: true, onSuccess: () => passwordForm.reset() });

const passwordFields = [
    { key: 'current_password', label: 'Senha atual', autocomplete: 'current-password' },
    { key: 'password', label: 'Nova senha', autocomplete: 'new-password' },
    { key: 'password_confirmation', label: 'Confirmar nova senha', autocomplete: 'new-password' },
];

const sessionsForm = useForm({ current_password: '' });
const endOtherSessions = () =>
    sessionsForm.delete('/api/profile/sessions', { preserveScroll: true, onSuccess: () => sessionsForm.reset() });

const dateFormat = new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'America/Sao_Paulo',
});
const formatDate = (timestamp) => dateFormat.format(new Date(timestamp * 1000));
</script>

<template>
    <Head title="Meu perfil" />

    <div class="space-y-3">
        <PageHeader title="Meu perfil" />


        <div class="grid items-start gap-3 lg:grid-cols-2">
            <div class="min-w-0 space-y-3">
                <section class="rounded-xl border border-farol p-3">
                    <h2 class="mb-3 font-semibold">Foto</h2>

                    <div class="flex items-center gap-4">
                        <UserAvatar :user="user" class="size-20 bg-farol text-2xl" />

                        <div class="space-y-2">
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    :disabled="photoForm.processing"
                                    class="cursor-pointer rounded-lg bg-azul px-4 py-2 text-sm font-semibold text-white hover:bg-noite disabled:opacity-60"
                                    @click="fileInput.click()"
                                >
                                    {{ photoForm.processing ? 'Enviando...' : user.photo_url ? 'Trocar foto' : 'Enviar foto' }}
                                </button>
                                <button
                                    v-if="user.photo_url"
                                    type="button"
                                    class="cursor-pointer rounded-lg border border-farol px-4 py-2 text-sm hover:bg-gelo"
                                    @click="removePhoto"
                                >
                                    Remover
                                </button>
                            </div>
                            <p class="text-xs text-noite/60">JPG, PNG ou WebP, até 2 MB.</p>
                            <p v-if="photoForm.errors.photo" role="alert" class="text-sm text-terra">{{ photoForm.errors.photo }}</p>
                        </div>

                        <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="sendPhoto" />
                    </div>
                </section>

                <form class="space-y-3 rounded-xl border border-farol p-3" @submit.prevent="saveProfile">
                    <h2 class="font-semibold">Dados pessoais</h2>

                    <div>
                        <FloatLabel variant="on">
                            <InputText id="name" v-model="profileForm.name" autocomplete="name" :invalid="Boolean(profileForm.errors.name)" required fluid />
                            <label for="name">Nome</label>
                        </FloatLabel>
                        <p v-if="profileForm.errors.name" class="mt-1 text-sm text-terra">{{ profileForm.errors.name }}</p>
                    </div>

                    <div>
                        <FloatLabel variant="on">
                            <InputText id="email" v-model="profileForm.email" type="email" autocomplete="email" :invalid="Boolean(profileForm.errors.email)" required fluid />
                            <label for="email">E-mail</label>
                        </FloatLabel>
                        <p v-if="profileForm.errors.email" class="mt-1 text-sm text-terra">{{ profileForm.errors.email }}</p>
                    </div>

                    <div v-if="emailChanged">
                        <FloatLabel variant="on">
                            <InputText
                                id="email_password"
                                v-model="profileForm.current_password"
                                type="password"
                                autocomplete="current-password"
                                :invalid="Boolean(profileForm.errors.current_password)"
                                required
                                fluid
                            />
                            <label for="email_password">Senha atual, para trocar o e-mail</label>
                        </FloatLabel>
                        <p v-if="profileForm.errors.current_password" class="mt-1 text-sm text-terra">{{ profileForm.errors.current_password }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="profileForm.processing"
                        class="cursor-pointer rounded-lg bg-azul px-4 py-2 text-sm font-semibold text-white hover:bg-noite disabled:opacity-60"
                    >
                        Salvar dados
                    </button>
                </form>
            </div>

            <div class="min-w-0 space-y-3">
                <form class="space-y-3 rounded-xl border border-farol p-3" @submit.prevent="savePassword">
                    <h2 class="font-semibold">Alterar senha</h2>

                    <div v-for="field in passwordFields" :key="field.key">
                        <FloatLabel variant="on">
                            <InputText
                                :id="field.key"
                                v-model="passwordForm[field.key]"
                                type="password"
                                :autocomplete="field.autocomplete"
                                :invalid="Boolean(passwordForm.errors[field.key])"
                                required
                                fluid
                            />
                            <label :for="field.key">{{ field.label }}</label>
                        </FloatLabel>
                        <p v-if="passwordForm.errors[field.key]" class="mt-1 text-sm text-terra">{{ passwordForm.errors[field.key] }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="passwordForm.processing"
                        class="cursor-pointer rounded-lg bg-azul px-4 py-2 text-sm font-semibold text-white hover:bg-noite disabled:opacity-60"
                    >
                        Alterar senha
                    </button>
                </form>

                <section class="rounded-xl border border-farol p-3">
                    <h2 class="mb-1 font-semibold">Sessões ativas</h2>
                    <p class="mb-3 text-sm text-noite/60">Aparelhos em que sua conta está aberta.</p>

                    <ul class="max-h-64 divide-y divide-farol overflow-y-auto">
                        <li v-for="(session, index) in sessions" :key="index" class="flex items-center gap-3 py-2">
                            <i class="pi pi-desktop text-azul" aria-hidden="true"></i>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ session.device }}</p>
                                <p class="truncate text-xs text-noite/60">
                                    {{ session.ip }} · último acesso em {{ formatDate(session.last_activity) }}
                                </p>
                            </div>
                            <span v-if="session.current" class="rounded-md bg-farol px-2 py-1 text-xs font-semibold text-azul">
                                Este aparelho
                            </span>
                        </li>
                    </ul>

                    <form class="mt-3 space-y-3 border-t border-farol pt-3" @submit.prevent="endOtherSessions">
                        <p class="text-sm">Para desconectar os outros aparelhos, inclusive os com "Manter conectado", confirme sua senha.</p>
                        <div>
                            <FloatLabel variant="on">
                                <InputText
                                    id="sessions_password"
                                    v-model="sessionsForm.current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    :invalid="Boolean(sessionsForm.errors.current_password)"
                                    required
                                    fluid
                                />
                                <label for="sessions_password">Senha atual</label>
                            </FloatLabel>
                            <p v-if="sessionsForm.errors.current_password" class="mt-1 text-sm text-terra">
                                {{ sessionsForm.errors.current_password }}
                            </p>
                        </div>
                        <button
                            type="submit"
                            :disabled="sessionsForm.processing"
                            class="cursor-pointer rounded-lg border border-azul px-4 py-2 text-sm font-semibold text-azul hover:bg-farol disabled:opacity-60"
                        >
                            Sair dos outros aparelhos
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</template>
