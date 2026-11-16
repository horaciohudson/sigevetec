<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUpRight,
    Github,
    Instagram,
    Linkedin,
    Mail,
    MapPin,
    Menu,
    Phone,
    X,
} from '@lucide/vue';
import { ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { about, dashboard, home, login } from '@/routes';
import { create as contactCreate } from '@/routes/contact';
import { index as projectsIndex } from '@/routes/projects';
import { index as servicesIndex } from '@/routes/services';

const page = usePage();
const { isCurrentOrParentUrl } = useCurrentUrl();
const mobileOpen = ref(false);

const navItems = [
    { title: 'Início', href: home() },
    { title: 'Serviços', href: servicesIndex() },
    { title: 'Projetos', href: projectsIndex() },
    { title: 'Sobre', href: about() },
    { title: 'Contato', href: contactCreate() },
];

const year = new Date().getFullYear();
</script>

<template>
    <div
        class="dark min-h-screen bg-[#05070d] text-slate-100 selection:bg-cyan-400/30 selection:text-white"
    >
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div
                class="absolute -top-48 left-1/2 h-[32rem] w-[46rem] -translate-x-1/2 rounded-full bg-violet-600/20 blur-3xl"
            />
            <div
                class="absolute top-1/3 -right-40 h-96 w-96 rounded-full bg-cyan-500/10 blur-3xl"
            />
            <div
                class="absolute bottom-0 -left-40 h-96 w-96 rounded-full bg-emerald-500/10 blur-3xl"
            />
        </div>

        <header
            class="sticky top-0 z-40 border-b border-white/5 bg-[#05070d]/80 backdrop-blur-xl"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8"
            >
                <Link :href="home()" class="flex shrink-0 items-center gap-3">
                    <span
                        class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-violet-500 via-indigo-500 to-cyan-400 text-white shadow-lg shadow-violet-500/30"
                    >
                        <AppLogoIcon class="size-5" />
                    </span>
                    <span class="text-base font-semibold tracking-tight">
                        Sigevet<span class="text-cyan-400">ec</span>
                    </span>
                </Link>

                <nav class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="item in navItems"
                        :key="item.title"
                        :href="item.href"
                        class="rounded-lg px-3 py-2 text-sm text-slate-400 transition-colors hover:text-white"
                        :class="{
                            'bg-white/5 text-white': isCurrentOrParentUrl(item.href),
                        }"
                    >
                        {{ item.title }}
                    </Link>
                </nav>

                <div class="hidden items-center gap-3 md:flex">
                    <Link
                        :href="page.props.auth.user ? dashboard() : login()"
                        class="text-sm text-slate-400 transition-colors hover:text-white"
                    >
                        {{ page.props.auth.user ? 'Painel' : 'Entrar' }}
                    </Link>
                    <Link
                        :href="contactCreate()"
                        class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-950 transition-colors hover:bg-cyan-300"
                    >
                        Fale com a gente
                        <ArrowRight class="size-4" />
                    </Link>
                </div>

                <button
                    type="button"
                    class="grid size-10 place-items-center rounded-lg border border-white/10 text-slate-300 md:hidden"
                    :aria-label="mobileOpen ? 'Fechar menu' : 'Abrir menu'"
                    @click="mobileOpen = !mobileOpen"
                >
                    <X v-if="mobileOpen" class="size-5" />
                    <Menu v-else class="size-5" />
                </button>
            </div>

            <div
                v-if="mobileOpen"
                class="border-t border-white/5 px-4 pt-3 pb-5 md:hidden"
            >
                <nav class="flex flex-col gap-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.title"
                        :href="item.href"
                        class="rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-white/5 hover:text-white"
                        @click="mobileOpen = false"
                    >
                        {{ item.title }}
                    </Link>
                    <Link
                        :href="page.props.auth.user ? dashboard() : login()"
                        class="rounded-lg px-3 py-2.5 text-sm text-slate-300 hover:bg-white/5 hover:text-white"
                    >
                        {{ page.props.auth.user ? 'Painel' : 'Entrar' }}
                    </Link>
                    <Link
                        :href="contactCreate()"
                        class="mt-2 inline-flex items-center justify-center gap-2 rounded-full bg-white px-4 py-2.5 text-sm font-semibold text-slate-950"
                    >
                        Fale com a gente
                        <ArrowRight class="size-4" />
                    </Link>
                </nav>
            </div>
        </header>

        <main class="relative">
            <slot />
        </main>

        <footer class="relative border-t border-white/5">
            <div
                class="mx-auto grid w-full max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-4 lg:px-8"
            >
                <div class="lg:col-span-2">
                    <Link :href="home()" class="flex items-center gap-3">
                        <span
                            class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-violet-500 via-indigo-500 to-cyan-400 text-white"
                        >
                            <AppLogoIcon class="size-5" />
                        </span>
                        <span class="text-base font-semibold">
                            Sigevet<span class="text-cyan-400">ec</span>
                        </span>
                    </Link>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-400">
                        Engenharia de software sob medida para empresas que
                        precisam de sistemas desktop, sites e produtos SaaS
                        confiáveis.
                    </p>
                    <div class="mt-6 flex items-center gap-3">
                        <a
                            href="https://github.com"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="grid size-9 place-items-center rounded-lg border border-white/10 text-slate-400 transition-colors hover:border-white/20 hover:text-white"
                            aria-label="GitHub"
                        >
                            <Github class="size-4" />
                        </a>
                        <a
                            href="https://linkedin.com"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="grid size-9 place-items-center rounded-lg border border-white/10 text-slate-400 transition-colors hover:border-white/20 hover:text-white"
                            aria-label="LinkedIn"
                        >
                            <Linkedin class="size-4" />
                        </a>
                        <a
                            href="https://instagram.com"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="grid size-9 place-items-center rounded-lg border border-white/10 text-slate-400 transition-colors hover:border-white/20 hover:text-white"
                            aria-label="Instagram"
                        >
                            <Instagram class="size-4" />
                        </a>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-white">Navegação</h2>
                    <ul class="mt-4 space-y-3 text-sm text-slate-400">
                        <li>
                            <Link :href="servicesIndex()" class="hover:text-white">
                                Serviços
                            </Link>
                        </li>
                        <li>
                            <Link :href="projectsIndex()" class="hover:text-white">
                                Projetos
                            </Link>
                        </li>
                        <li>
                            <Link :href="about()" class="hover:text-white">
                                Sobre nós
                            </Link>
                        </li>
                        <li>
                            <Link :href="contactCreate()" class="hover:text-white">
                                Contato
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-white">Contato</h2>
                    <ul class="mt-4 space-y-3 text-sm text-slate-400">
                        <li class="flex items-start gap-2.5">
                            <Mail class="mt-0.5 size-4 shrink-0 text-cyan-400" />
                            <a href="mailto:contato@sigevetec.com.br" class="hover:text-white">
                                contato@sigevetec.com.br
                            </a>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <Phone class="mt-0.5 size-4 shrink-0 text-cyan-400" />
                            <span>(48) 3030-1200</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <MapPin class="mt-0.5 size-4 shrink-0 text-cyan-400" />
                            <span>Florianópolis, SC — atendimento remoto em todo o Brasil</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-white/5">
                <div
                    class="mx-auto flex w-full max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8"
                >
                    <p>© {{ year }} Sigevetec. Todos os direitos reservados.</p>
                    <p class="flex items-center gap-1.5">
                        Software feito com cuidado no Brasil
                        <ArrowUpRight class="size-3.5" />
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>
