export type Service = {
    id: number;
    title: string;
    slug: string;
    tagline: string;
    description: string;
    icon: string;
    features: string[];
    starting_price: number | null;
    is_featured: boolean;
    sort_order: number;
};

export type Project = {
    id: number;
    title: string;
    slug: string;
    client: string;
    category: 'desktop' | 'web' | 'saas';
    summary: string;
    description: string;
    stack: string[];
    accent: string;
    year: number;
    url: string | null;
    is_featured: boolean;
};

export type ContactMessage = {
    id: number;
    name: string;
    subject: string;
    email: string;
    phone: string | null;
    company: string | null;
    service_interest: string | null;
    budget: string | null;
    message: string;
    status: 'new' | 'read' | 'in_progress' | 'replied' | 'archived';
    replied_at: string | null;
    created_at: string;
    updated_at: string;
    replies?: ContactMessageReply[];
};

export type ContactMessageReply = {
    id: number;
    recipient: string;
    subject: string;
    body: string;
    status: 'pending' | 'sent' | 'failed';
    sent_at: string | null;
    error_message: string | null;
    created_at: string;
};

export type ContactMessageTimelineItem = {
    id: string;
    kind: 'event' | 'reply' | 'note';
    type: string;
    description: string;
    date: string | null;
    old_value: string | null;
    new_value: string | null;
    responsible: string | null;
    subject: string | null;
    recipient: string | null;
    body: string | null;
    status: 'pending' | 'sent' | 'failed' | null;
};

export type ContactMessageNote = {
    id: number;
    body: string;
    created_at: string | null;
    author: string | null;
};

export type ClientContactMessageSummary = {
    id: number;
    subject: string;
    status: string;
    status_label: string;
    created_at: string | null;
    updated_at: string | null;
};

export type ClientContactMessageReply = {
    id: number;
    subject: string;
    body: string;
    sent_at: string | null;
};

export type ClientContactMessageHistoryItem = {
    id: number;
    type:
        | 'message_received'
        | 'service_started'
        | 'message_archived'
        | 'message_reopened';
    label: string;
    created_at: string | null;
};

export type ClientContactMessage = {
    id: number;
    subject: string;
    message: string;
    status: string;
    status_label: string;
    created_at: string | null;
    updated_at: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
};

export type SiteStats = {
    projects: number;
    clients: number;
    years: number;
    satisfaction: number;
};

export type Option = {
    value: string;
    label: string;
};

export type MessageVolumePoint = {
    date: string;
    label: string;
    count: number;
};

export type MessageProductivity = {
    firstResponseMinutes: number | null;
    firstResponseSamples: number;
    archiveMinutes: number | null;
    archiveSamples: number;
};
