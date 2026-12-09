<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BriefcaseBusiness,
    CircleUserRound,
    Mail,
    MessageSquare,
    Wrench,
} from '@lucide/vue';
import { edit as profileEdit } from '@/routes/profile';
import { index as projectsIndex } from '@/routes/projects';
import { index as servicesIndex } from '@/routes/services';
import { create as contactCreate } from '@/routes/contact';
import { index as clientMessagesIndex } from '@/routes/client/messages';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: '/dashboard',
            },
        ],
    },
});
</script>

<template>
    <Head title="Área do cliente" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <section
            class="rounded-xl border bg-card p-6 text-card-foreground shadow-sm sm:p-8"
        >
            <p class="text-sm font-medium text-primary">SIGEVETEC</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                Olá, {{ $page.props.auth.user.name.split(' ')[0] }}!
            </h1>
            <p
                class="mt-2 max-w-2xl text-sm text-muted-foreground sm:text-base"
            >
                Bem-vindo à sua área pessoal no SIGEVETEC.
            </p>
        </section>

        <section>
            <div class="mb-4">
                <h2 class="text-lg font-semibold tracking-tight">
                    Atalhos principais
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Acesse rapidamente as informações e os caminhos mais
                    importantes.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Link
                    :href="profileEdit()"
                    class="group rounded-xl border bg-card p-5 text-card-foreground shadow-sm transition-colors hover:bg-accent/40"
                >
                    <CircleUserRound class="size-6 text-primary" />
                    <h3 class="mt-5 font-semibold">Meu perfil</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Acesse seus dados cadastrais.
                    </p>
                    <ArrowUpRight
                        class="mt-5 size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    />
                </Link>

                <Link
                    :href="servicesIndex()"
                    class="group rounded-xl border bg-card p-5 text-card-foreground shadow-sm transition-colors hover:bg-accent/40"
                >
                    <Wrench class="size-6 text-emerald-500" />
                    <h3 class="mt-5 font-semibold">Serviços</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Conheça nossas soluções.
                    </p>
                    <ArrowUpRight
                        class="mt-5 size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    />
                </Link>

                <Link
                    :href="projectsIndex()"
                    class="group rounded-xl border bg-card p-5 text-card-foreground shadow-sm transition-colors hover:bg-accent/40"
                >
                    <BriefcaseBusiness class="size-6 text-violet-500" />
                    <h3 class="mt-5 font-semibold">Projetos</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Veja projetos já entregues.
                    </p>
                    <ArrowUpRight
                        class="mt-5 size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    />
                </Link>

                <Link
                    :href="contactCreate()"
                    class="group rounded-xl border bg-card p-5 text-card-foreground shadow-sm transition-colors hover:bg-accent/40"
                >
                    <Mail class="size-6 text-cyan-500" />
                    <h3 class="mt-5 font-semibold">Contato</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Fale com a equipe SIGEVETEC.
                    </p>
                    <ArrowUpRight
                        class="mt-5 size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    />
                </Link>

                <Link
                    :href="clientMessagesIndex()"
                    class="group rounded-xl border bg-card p-5 text-card-foreground shadow-sm transition-colors hover:bg-accent/40"
                >
                    <MessageSquare class="size-6 text-amber-500" />
                    <h3 class="mt-5 font-semibold">Minhas mensagens</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Acompanhe seus contatos e respostas.
                    </p>
                    <ArrowUpRight
                        class="mt-5 size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    />
                </Link>
            </div>
        </section>

        <section
            class="flex flex-col gap-4 rounded-xl border bg-card p-6 text-card-foreground shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-8"
        >
            <div>
                <h2 class="text-lg font-semibold">Precisa de atendimento?</h2>
                <p
                    class="mt-2 max-w-2xl text-sm leading-relaxed text-muted-foreground"
                >
                    Entre em contato com a equipe SIGEVETEC para conhecer nossas
                    soluções e solicitar informações.
                </p>
            </div>
            <Link
                :href="contactCreate()"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
            >
                Falar com a equipe
                <ArrowUpRight class="size-4" />
            </Link>
        </section>
    </div>
</template>
