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
    email: string;
    phone: string | null;
    company: string | null;
    service_interest: string | null;
    budget: string | null;
    message: string;
    status: 'new' | 'read' | 'replied' | 'archived';
    replied_at: string | null;
    created_at: string;
    updated_at: string;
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
