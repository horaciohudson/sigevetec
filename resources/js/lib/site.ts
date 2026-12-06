import type { Component } from 'vue';
import {
    Cloud,
    Database,
    Globe,
    Monitor,
    ShieldCheck,
    Workflow,
} from '@lucide/vue';

export const serviceIcons: Record<string, Component> = {
    monitor: Monitor,
    globe: Globe,
    cloud: Cloud,
    database: Database,
    shield: ShieldCheck,
    workflow: Workflow,
};

export const projectCategoryLabels: Record<
    string,
    { label: string; short: string }
> = {
    desktop: { label: 'Sistema Desktop', short: 'Desktop' },
    web: { label: 'Site', short: 'Web' },
    saas: { label: 'SaaS', short: 'SaaS' },
};

export const projectAccents: Record<
    string,
    { badge: string; glow: string; gradient: string; text: string }
> = {
    violet: {
        badge: 'border-violet-400/30 bg-violet-500/10 text-violet-200',
        glow: 'from-violet-500/30 via-indigo-500/10 to-transparent',
        gradient: 'from-violet-500 via-indigo-500 to-slate-900',
        text: 'text-violet-300',
    },
    cyan: {
        badge: 'border-cyan-400/30 bg-cyan-500/10 text-cyan-200',
        glow: 'from-cyan-400/30 via-sky-500/10 to-transparent',
        gradient: 'from-cyan-400 via-sky-500 to-slate-900',
        text: 'text-cyan-300',
    },
    emerald: {
        badge: 'border-emerald-400/30 bg-emerald-500/10 text-emerald-200',
        glow: 'from-emerald-400/30 via-teal-500/10 to-transparent',
        gradient: 'from-emerald-400 via-teal-500 to-slate-900',
        text: 'text-emerald-300',
    },
};

export const statusStyles: Record<
    string,
    { badge: string; dot: string }
> = {    new: {
        badge: 'border-cyan-500/30 bg-cyan-500/10 text-cyan-700 dark:text-cyan-300',
        dot: 'bg-cyan-500',
    },
    read: {
        badge: 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
        dot: 'bg-amber-500',
    },
    in_progress: {
        badge: 'border-violet-500/30 bg-violet-500/10 text-violet-700 dark:text-violet-300',
        dot: 'bg-violet-500',
    },
    replied: {
        badge: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
        dot: 'bg-emerald-500',
    },
    archived: {
        badge: 'border-slate-400/30 bg-slate-500/10 text-slate-600 dark:text-slate-300',
        dot: 'bg-slate-400',
    },
};

export const contactStatusLabels: Record<string, string> = {
    new: 'Nova',
    read: 'Lida',
    in_progress: 'Em atendimento',
    replied: 'Respondida',
    archived: 'Arquivada',
};

export function formatCurrency(value: number | null): string | null {
    if (value === null || value === 0) {
        return null;
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
        maximumFractionDigits: 0,
    }).format(value);
}

export function formatDate(value: string): string {
    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

export function formatDateTime(value: string): string {
    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}
