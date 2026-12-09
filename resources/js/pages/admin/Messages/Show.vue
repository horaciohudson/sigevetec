<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Building2,
    CalendarClock,
    Check,
    Mail,
    Phone,
    Trash2,
    Wallet,
    CheckCircle2,
    CircleAlert,
    CircleDot,
    Clock3,
    MailCheck,
    StickyNote,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { contactStatusLabels, formatDateTime, statusStyles } from '@/lib/site';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    destroy as destroyMessage,
    index as messagesIndex,
    update as updateMessage,
    reply as replyToMessage,
} from '@/routes/admin/messages';
import { store as storeMessageNote } from '@/routes/admin/messages/notes';
import type {
    ContactMessage,
    ContactMessageNote,
    ContactMessageTimelineItem,
    Option,
} from '@/types';

const props = defineProps<{
    message: ContactMessage;
    statuses: Option[];
    timeline: ContactMessageTimelineItem[];
    notes: ContactMessageNote[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: adminDashboard() },
            { title: 'Mensagens', href: messagesIndex() },
            { title: 'Detalhes', href: '#' },
        ],
    },
});

const selectedStatus = ref(props.message.status);
const saving = ref(false);
const deleting = ref(false);
const replying = ref(false);
const showingReplyForm = ref(
    ['new', 'read', 'in_progress'].includes(props.message.status),
);
const replySubject = ref(`Re: ${props.message.subject}`);
const replyBody = ref('');
const noteBody = ref('');
const savingNote = ref(false);

const statusStyle = computed(
    () => statusStyles[props.message.status] ?? statusStyles.new,
);

function timelineIcon(item: ContactMessageTimelineItem) {
    if (item.type === 'reply_sent') {
        return MailCheck;
    }

    if (item.type === 'reply_failed') {
        return CircleAlert;
    }

    if (item.type === 'message_received') {
        return Mail;
    }

    if (item.type === 'message_archived') {
        return CheckCircle2;
    }

    if (item.type === 'internal_note_added') {
        return StickyNote;
    }

    if (item.type === 'status_changed' || item.type === 'service_started') {
        return Clock3;
    }

    return CircleDot;
}

function timelineIconClass(item: ContactMessageTimelineItem): string {
    return item.type === 'reply_failed'
        ? 'bg-destructive/10 text-destructive'
        : item.kind === 'reply'
          ? 'bg-primary/10 text-primary'
          : item.kind === 'note'
            ? 'bg-amber-500/10 text-amber-600 dark:text-amber-300'
            : 'bg-muted text-muted-foreground';
}

function timelineSupplement(item: ContactMessageTimelineItem): string | null {
    if (item.old_value && item.new_value) {
        return `${item.old_value} → ${item.new_value}`;
    }

    if (item.status === 'failed') {
        return 'Envio não concluído';
    }

    if (item.status === 'sent') {
        return 'Enviada';
    }

    return null;
}

function saveStatus(): void {
    saving.value = true;

    router.patch(
        updateMessage.url({ contactMessage: props.message.id }),
        { status: selectedStatus.value },
        {
            preserveScroll: true,
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}

function removeMessage(): void {
    if (
        !window.confirm(
            'Tem certeza que deseja remover esta mensagem? Essa ação não pode ser desfeita.',
        )
    ) {
        return;
    }

    deleting.value = true;
    router.delete(destroyMessage.url({ contactMessage: props.message.id }), {
        onFinish: () => {
            deleting.value = false;
        },
    });
}

function sendReply(): void {
    replying.value = true;

    router.post(
        replyToMessage.url({ contactMessage: props.message.id }),
        {
            subject: replySubject.value,
            body: replyBody.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showingReplyForm.value = false;
                replyBody.value = '';
            },
            onFinish: () => {
                replying.value = false;
            },
        },
    );
}

function addNote(): void {
    savingNote.value = true;

    router.post(
        storeMessageNote.url({ contactMessage: props.message.id }),
        { body: noteBody.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                noteBody.value = '';
            },
            onFinish: () => {
                savingNote.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="`Mensagem de ${message.name}`" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                :href="messagesIndex()"
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Voltar para mensagens
            </Link>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md border border-destructive/30 px-3 py-2 text-sm font-medium text-destructive transition-colors hover:bg-destructive/10 disabled:opacity-50"
                :disabled="deleting"
                @click="removeMessage"
            >
                <Trash2 class="size-4" />
                Remover
            </button>
        </div>

        <div class="grid gap-4 lg:grid-cols-[1.5fr_0.5fr]">
            <div
                class="rounded-xl border bg-card text-card-foreground shadow-sm"
            >
                <div class="border-b px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span
                            class="grid size-10 place-items-center rounded-full bg-muted text-sm font-semibold uppercase"
                        >
                            {{ message.name.charAt(0) }}
                        </span>
                        <div class="min-w-0">
                            <h1 class="truncate text-lg font-semibold">
                                {{ message.name }}
                            </h1>
                            <p class="text-xs text-muted-foreground">
                                {{ formatDateTime(message.created_at) }}
                            </p>
                        </div>
                        <span
                            class="ml-auto rounded-full border px-2.5 py-1 text-[11px] font-medium"
                            :class="statusStyle.badge"
                        >
                            {{
                                contactStatusLabels[message.status] ??
                                message.status
                            }}
                        </span>
                    </div>
                </div>

                <div class="space-y-4 px-5 py-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <a
                            :href="`mailto:${message.email}`"
                            class="flex items-start gap-2.5 rounded-lg border p-3 transition-colors hover:bg-accent/40"
                        >
                            <Mail class="mt-0.5 size-4 text-muted-foreground" />
                            <div class="min-w-0">
                                <p class="text-[11px] text-muted-foreground">
                                    E-mail
                                </p>
                                <p class="truncate text-sm font-medium">
                                    {{ message.email }}
                                </p>
                            </div>
                        </a>

                        <div
                            class="flex items-start gap-2.5 rounded-lg border p-3"
                        >
                            <Phone
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <div>
                                <p class="text-[11px] text-muted-foreground">
                                    Telefone
                                </p>
                                <p class="text-sm font-medium">
                                    {{ message.phone ?? 'Não informado' }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2.5 rounded-lg border p-3"
                        >
                            <Building2
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <div>
                                <p class="text-[11px] text-muted-foreground">
                                    Empresa
                                </p>
                                <p class="text-sm font-medium">
                                    {{ message.company ?? 'Não informado' }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2.5 rounded-lg border p-3"
                        >
                            <Wallet
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <div>
                                <p class="text-[11px] text-muted-foreground">
                                    Orçamento previsto
                                </p>
                                <p class="text-sm font-medium">
                                    {{ message.budget ?? 'Não informado' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] text-muted-foreground">Assunto</p>
                        <p class="mt-1 text-sm font-medium">
                            {{ message.subject }}
                        </p>
                    </div>

                    <div>
                        <p class="text-[11px] text-muted-foreground">
                            Serviço de interesse
                        </p>
                        <p class="mt-1 text-sm font-medium">
                            {{ message.service_interest ?? 'Não informado' }}
                        </p>
                    </div>

                    <div class="rounded-lg border bg-muted/30 p-4">
                        <p class="text-[11px] text-muted-foreground">
                            Mensagem
                        </p>
                        <p
                            class="mt-2 text-sm leading-relaxed whitespace-pre-line"
                        >
                            {{ message.message }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div
                    class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2 class="text-sm font-semibold">
                        Histórico do atendimento
                    </h2>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Acontecimentos registrados durante o atendimento.
                    </p>

                    <div v-if="timeline.length" class="mt-5 space-y-0">
                        <div
                            v-for="(item, index) in timeline"
                            :key="item.id"
                            class="relative flex gap-3 pb-5 last:pb-0"
                        >
                            <div
                                v-if="index < timeline.length - 1"
                                class="absolute top-8 left-4 h-[calc(100%-1.25rem)] w-px bg-border"
                            />
                            <div
                                class="relative z-10 grid size-8 shrink-0 place-items-center rounded-full"
                                :class="timelineIconClass(item)"
                            >
                                <component
                                    :is="timelineIcon(item)"
                                    class="size-4"
                                />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex flex-wrap items-start justify-between gap-2"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            {{ item.description }}
                                        </p>
                                        <p
                                            class="mt-0.5 text-xs text-muted-foreground"
                                        >
                                            {{ item.type }}
                                            <template v-if="item.responsible">
                                                ·
                                                {{ item.responsible }}</template
                                            >
                                        </p>
                                    </div>
                                    <time
                                        v-if="item.date"
                                        class="shrink-0 text-[11px] text-muted-foreground"
                                    >
                                        {{ formatDateTime(item.date) }}
                                    </time>
                                </div>

                                <p
                                    v-if="timelineSupplement(item)"
                                    class="mt-2 text-xs text-muted-foreground"
                                >
                                    {{ timelineSupplement(item) }}
                                </p>

                                <details
                                    v-if="item.kind === 'reply'"
                                    class="mt-3 rounded-md border bg-muted/30 p-3"
                                >
                                    <summary
                                        class="cursor-pointer text-xs font-medium"
                                    >
                                        Ver resposta
                                    </summary>
                                    <dl class="mt-3 space-y-2 text-xs">
                                        <div>
                                            <dt class="text-muted-foreground">
                                                Assunto
                                            </dt>
                                            <dd class="font-medium">
                                                {{ item.subject }}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="text-muted-foreground">
                                                Destinatário
                                            </dt>
                                            <dd class="font-medium">
                                                {{ item.recipient }}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="text-muted-foreground">
                                                Mensagem
                                            </dt>
                                            <dd
                                                class="mt-1 leading-relaxed whitespace-pre-wrap"
                                            >
                                                {{ item.body }}
                                            </dd>
                                        </div>
                                    </dl>
                                </details>
                                <div
                                    v-else-if="item.kind === 'note'"
                                    class="mt-3 rounded-md border border-amber-500/20 bg-amber-500/5 p-3 text-xs"
                                >
                                    <p
                                        class="leading-relaxed whitespace-pre-wrap"
                                    >
                                        {{ item.body }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p
                        v-else
                        class="mt-4 rounded-md border border-dashed p-4 text-xs text-muted-foreground"
                    >
                        Nenhum acontecimento registrado para esta mensagem.
                    </p>
                </div>

                <div
                    class="rounded-xl border border-amber-500/20 bg-amber-500/5 p-5 text-card-foreground shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="grid size-8 shrink-0 place-items-center rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-300"
                        >
                            <StickyNote class="size-4" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold">
                                Observações internas
                            </h2>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Visíveis somente para a equipe administrativa.
                            </p>
                        </div>
                    </div>

                    <form class="mt-4 space-y-3" @submit.prevent="addNote">
                        <textarea
                            v-model="noteBody"
                            maxlength="5000"
                            required
                            rows="4"
                            placeholder="Registre uma orientação ou informação interna sobre este atendimento."
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <Button
                            type="submit"
                            :disabled="savingNote || !noteBody.trim()"
                        >
                            <StickyNote class="size-4" />
                            {{
                                savingNote
                                    ? 'Registrando...'
                                    : 'Registrar observação'
                            }}
                        </Button>
                    </form>

                    <div
                        v-if="notes.length"
                        class="mt-5 space-y-3 border-t border-amber-500/20 pt-4"
                    >
                        <article
                            v-for="note in notes"
                            :key="note.id"
                            class="rounded-md border bg-background/70 p-3"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted-foreground"
                            >
                                <span>{{
                                    note.author ?? 'Usuário removido'
                                }}</span>
                                <time v-if="note.created_at">{{
                                    formatDateTime(note.created_at)
                                }}</time>
                            </div>
                            <p
                                class="mt-2 text-sm leading-relaxed whitespace-pre-wrap"
                            >
                                {{ note.body }}
                            </p>
                        </article>
                    </div>
                    <p v-else class="mt-4 text-xs text-muted-foreground">
                        Nenhuma observação interna registrada.
                    </p>
                </div>

                <div
                    class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2 class="text-sm font-semibold">Status do atendimento</h2>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Atualize conforme o contato avança.
                    </p>

                    <select
                        v-model="selectedStatus"
                        class="mt-4 h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                    >
                        <option
                            v-for="status in statuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>

                    <Button
                        type="button"
                        class="mt-3 w-full"
                        :disabled="saving || selectedStatus === message.status"
                        @click="saveStatus"
                    >
                        <Check class="size-4" />
                        Salvar status
                    </Button>
                </div>

                <div
                    class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2 class="text-sm font-semibold">Histórico</h2>
                    <dl class="mt-4 space-y-3 text-xs">
                        <div class="flex items-start justify-between gap-3">
                            <dt
                                class="flex items-center gap-1.5 text-muted-foreground"
                            >
                                <CalendarClock class="size-3.5" />
                                Recebida em
                            </dt>
                            <dd class="text-right font-medium">
                                {{ formatDateTime(message.created_at) }}
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-muted-foreground">Atualizada em</dt>
                            <dd class="text-right font-medium">
                                {{ formatDateTime(message.updated_at) }}
                            </dd>
                        </div>
                        <div
                            v-if="message.replied_at"
                            class="flex items-start justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">Respondida em</dt>
                            <dd class="text-right font-medium">
                                {{ formatDateTime(message.replied_at) }}
                            </dd>
                        </div>
                    </dl>

                    <Button
                        type="button"
                        class="mt-4 w-full"
                        variant="outline"
                        @click="showingReplyForm = !showingReplyForm"
                    >
                        <Mail class="size-4" />
                        {{
                            showingReplyForm ? 'Cancelar resposta' : 'Responder'
                        }}
                    </Button>

                    <form
                        v-if="showingReplyForm"
                        class="mt-4 space-y-3 border-t pt-4"
                        @submit.prevent="sendReply"
                    >
                        <div>
                            <label class="text-xs text-muted-foreground"
                                >Destinatário</label
                            >
                            <input
                                :value="message.email"
                                readonly
                                class="mt-1 h-9 w-full rounded-md border bg-muted/40 px-3 text-sm"
                            />
                        </div>
                        <div>
                            <label
                                for="reply-subject"
                                class="text-xs text-muted-foreground"
                                >Assunto</label
                            >
                            <input
                                id="reply-subject"
                                v-model="replySubject"
                                maxlength="180"
                                required
                                class="mt-1 h-9 w-full rounded-md border bg-transparent px-3 text-sm"
                            />
                        </div>
                        <div>
                            <label
                                for="reply-body"
                                class="text-xs text-muted-foreground"
                                >Mensagem</label
                            >
                            <textarea
                                id="reply-body"
                                v-model="replyBody"
                                maxlength="10000"
                                required
                                rows="7"
                                class="mt-1 w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                            />
                        </div>
                        <Button
                            type="submit"
                            class="w-full"
                            :disabled="replying"
                        >
                            {{ replying ? 'Enviando...' : 'Enviar resposta' }}
                        </Button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
