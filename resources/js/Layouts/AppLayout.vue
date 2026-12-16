<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import Popover from 'primevue/popover';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import UserAvatar from '../Components/UserAvatar.vue';

// Toda a navegação do sistema é declarada aqui: cada tela nova entra como um item.
const sections = [
    {
        title: 'Visão geral',
        items: [{ label: 'Dashboard', href: '/dashboard', icon: 'pi-chart-bar' }],
    },
];

// Ações do menu do perfil ainda sem tela: aparecem desativadas.
const upcomingActions = [
    { label: 'Aparência', icon: 'pi-palette' },
];

const profileMenu = ref();
const profileMenuOpen = ref(false);

const page = usePage();
const user = computed(() => page.props.auth.user);

const isActive = (href) => page.url === href || page.url.startsWith(`${href}/`) || page.url.startsWith(`${href}?`);

// Abaixo de 768px (o "md" do Tailwind) a sidebar vira uma gaveta sobre a página.
const mobileQuery = window.matchMedia('(max-width: 767px)');
const isMobile = ref(mobileQuery.matches);
const drawerOpen = ref(false);
const menuButton = ref();
const closeButton = ref();

const openDrawer = async () => {
    drawerOpen.value = true;
    await nextTick();
    closeButton.value?.focus();
};
const closeDrawer = async () => {
    if (!drawerOpen.value) {
        return;
    }

    drawerOpen.value = false;
    profileMenu.value?.hide();
    await nextTick();
    menuButton.value?.focus();
};

const onScreenChange = (event) => {
    isMobile.value = event.matches;
    drawerOpen.value = false;
};
const onKeydown = (event) => event.key === 'Escape' && closeDrawer();
mobileQuery.addEventListener('change', onScreenChange);
window.addEventListener('keydown', onKeydown);
onBeforeUnmount(() => {
    mobileQuery.removeEventListener('change', onScreenChange);
    window.removeEventListener('keydown', onKeydown);
});
watch(() => page.url, closeDrawer);

// A preferência de recolher vale só no desktop: a gaveta abre sempre completa.
const savedCollapsed = ref(localStorage.getItem('sidebar-collapsed') === 'true');
const collapsed = computed(() => !isMobile.value && savedCollapsed.value);
const toggleSidebar = () => {
    savedCollapsed.value = !savedCollapsed.value;
    localStorage.setItem('sidebar-collapsed', savedCollapsed.value);
};

const SECTIONS_KEY = 'sidebar-closed-sections';

// Um valor inválido no localStorage não pode impedir o menu de abrir.
const loadClosedSections = () => {
    try {
        const saved = JSON.parse(localStorage.getItem(SECTIONS_KEY));

        return Array.isArray(saved) ? saved : [];
    } catch {
        return [];
    }
};

const closedSections = ref(loadClosedSections());
// No menu recolhido os itens ficam sempre visíveis.
const isOpen = (title) => collapsed.value || !closedSections.value.includes(title);
const toggleSection = (title) => {
    closedSections.value = closedSections.value.includes(title)
        ? closedSections.value.filter((closed) => closed !== title)
        : [...closedSections.value, title];
    localStorage.setItem(SECTIONS_KEY, JSON.stringify(closedSections.value));
};
</script>

<template>
    <div class="flex h-dvh flex-col overflow-hidden md:flex-row">
        <header class="flex shrink-0 items-center gap-3 bg-white px-3 py-2 shadow-md md:hidden" :inert="drawerOpen">
            <button
                ref="menuButton"
                type="button"
                class="size-10 cursor-pointer rounded-lg hover:bg-gelo"
                aria-label="Abrir menu"
                aria-controls="sidebar"
                :aria-expanded="drawerOpen"
                @click="openDrawer"
            >
                <i class="pi pi-bars" aria-hidden="true"></i>
            </button>
            <span class="size-8 shrink-0 rounded-full bg-azul" aria-hidden="true"></span>
            <span class="truncate text-base font-black">Projeto Dreams</span>
        </header>

        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-200"
            leave-to-class="opacity-0"
        >
            <div v-if="drawerOpen" class="fixed inset-0 z-30 bg-noite/50 md:hidden" @click="closeDrawer"></div>
        </Transition>

        <aside
            id="sidebar"
            class="fixed inset-y-0 left-0 z-40 flex shrink-0 flex-col bg-white transition-[width,translate] duration-200 motion-reduce:transition-none md:relative md:z-10 md:translate-x-0 md:shadow-md"
            :class="[collapsed ? 'w-16' : 'w-60 max-w-[85vw]', drawerOpen ? 'translate-x-0 shadow-md' : '-translate-x-full']"
            :inert="isMobile && !drawerOpen"
        >
            <div class="flex items-center gap-2.5 p-3" :class="collapsed && 'justify-center px-2'">
                <span class="size-8 shrink-0 rounded-full bg-azul" aria-hidden="true"></span>
                <span v-if="!collapsed" class="truncate text-base font-black">Projeto Dreams</span>
                <button
                    ref="closeButton"
                    type="button"
                    class="ml-auto size-10 shrink-0 cursor-pointer rounded-lg hover:bg-gelo md:hidden"
                    aria-label="Fechar menu"
                    @click="closeDrawer"
                >
                    <i class="pi pi-times" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="flex-1 divide-y divide-farol overflow-y-auto px-3" aria-label="Menu principal">
                <div v-for="section in sections" :key="section.title" class="py-2">
                    <button
                        v-if="!collapsed"
                        type="button"
                        class="mb-1 flex w-full cursor-pointer items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold tracking-wide text-noite/60 uppercase transition-colors hover:bg-gelo hover:text-azul"
                        :aria-expanded="isOpen(section.title)"
                        @click="toggleSection(section.title)"
                    >
                        {{ section.title }}
                        <i
                            class="pi pi-angle-down transition-transform duration-200"
                            :class="!isOpen(section.title) && '-rotate-90'"
                            aria-hidden="true"
                        ></i>
                    </button>

                    <!-- A transição de grid-template-rows anima a altura sem precisar medi-la. -->
                    <div
                        class="grid transition-[grid-template-rows,opacity] duration-200 ease-out motion-reduce:transition-none"
                        :class="isOpen(section.title) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr] opacity-0'"
                        :inert="!isOpen(section.title)"
                    >
                        <ul class="min-h-0 space-y-1 overflow-hidden">
                            <li v-for="item in section.items" :key="item.href">
                                <Link
                                    :href="item.href"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm"
                                    :class="[
                                        isActive(item.href) ? 'bg-farol font-semibold text-azul' : 'hover:bg-gelo',
                                        collapsed && 'justify-center',
                                    ]"
                                    :aria-current="isActive(item.href) ? 'page' : undefined"
                                    @click="closeDrawer"
                                    :aria-label="item.label"
                                    v-tooltip.right="{ value: item.label, disabled: !collapsed }"
                                >
                                    <i class="pi" :class="item.icon" aria-hidden="true"></i>
                                    <span v-if="!collapsed">{{ item.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <div class="flex flex-col gap-2 border-t border-farol p-2" :class="collapsed && 'items-center'">
                <button
                    type="button"
                    class="flex cursor-pointer items-center gap-2.5 rounded-lg border p-1.5 text-left"
                    :class="profileMenuOpen ? 'border-azul bg-farol' : 'border-transparent hover:bg-gelo'"
                    aria-label="Menu do perfil"
                    v-tooltip.right="{ value: user?.name, disabled: !collapsed || profileMenuOpen }"
                    aria-haspopup="dialog"
                    :aria-expanded="profileMenuOpen"
                    @click="profileMenu.toggle($event)"
                >
                    <UserAvatar :user="user" class="size-8 text-sm" :class="profileMenuOpen ? 'bg-white' : 'bg-farol'" />
                    <span v-if="!collapsed" class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ user?.name }}</span>
                        <span class="block truncate text-xs text-noite/60">{{ user?.email }}</span>
                    </span>
                </button>

                <button
                    v-if="!isMobile"
                    type="button"
                    class="flex h-9 cursor-pointer items-center gap-3 rounded-lg text-sm hover:bg-gelo"
                    :class="collapsed ? 'w-9 justify-center' : 'px-3'"
                    :aria-label="collapsed ? 'Expandir menu' : 'Recolher menu'"
                    :aria-expanded="!collapsed"
                    v-tooltip.right="{ value: 'Expandir menu', disabled: !collapsed }"
                    @click="toggleSidebar"
                >
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="3" />
                        <path d="M9 5v14" />
                    </svg>
                    <span v-if="!collapsed">Recolher menu</span>
                </button>
            </div>

            <Popover ref="profileMenu" @show="profileMenuOpen = true" @hide="profileMenuOpen = false">
                <div class="w-60">
                    <div class="px-2 pb-3">
                        <p class="truncate text-sm font-semibold">{{ user?.name }}</p>
                        <p class="truncate text-xs text-noite/60">{{ user?.email }}</p>
                    </div>

                    <ul class="border-t border-farol py-2">
                        <li>
                            <Link
                                href="/profile"
                                class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-sm hover:bg-gelo"
                                @click="profileMenu.hide()"
                            >
                                <i class="pi pi-user" aria-hidden="true"></i>
                                Meu perfil
                            </Link>
                        </li>
                        <li v-for="action in upcomingActions" :key="action.label">
                            <button type="button" disabled class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-sm text-noite/40">
                                <i class="pi" :class="action.icon" aria-hidden="true"></i>
                                {{ action.label }}
                                <span class="ml-auto text-xs">em breve</span>
                            </button>
                        </li>
                    </ul>

                    <div class="border-t border-farol pt-2">
                        <Link
                            href="/api/logout"
                            method="post"
                            as="button"
                            class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-2 py-2 text-sm hover:bg-gelo"
                        >
                            <i class="pi pi-sign-out" aria-hidden="true"></i>
                            Sair
                        </Link>
                    </div>
                </div>
            </Popover>
        </aside>

        <main class="min-h-0 min-w-0 flex-1 bg-gelo p-2 md:p-3" :inert="drawerOpen">
            <div class="h-full overflow-auto rounded-xl border border-farol bg-white p-2 md:p-3">
                <slot />
            </div>
        </main>
    </div>
</template>
