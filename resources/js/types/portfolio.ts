export type PortfolioItemType = 'product' | 'module';
export type PortfolioStatus = 'available' | 'in_development' | 'planned';

export type PortfolioCategory = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    sort_order: number;
    is_published: boolean;
};

export type PortfolioImage = {
    id: number;
    disk: string;
    path: string;
    url?: string;
    alt: string;
    caption: string | null;
    sort_order: number;
    is_cover: boolean;
};

export type PortfolioItem = {
    id: number;
    parent_id: number | null;
    category_id: number | null;
    type: PortfolioItemType;
    title: string;
    slug: string;
    short_description: string;
    description: string;
    technologies: string[] | null;
    features: string[] | null;
    status: PortfolioStatus;
    demo_url: string | null;
    github_url: string | null;
    documentation_url: string | null;
    is_published: boolean;
    published_at: string | null;
    is_featured: boolean;
    sort_order: number;
    updated_at: string;
    parent?: Pick<PortfolioItem, 'id' | 'title' | 'slug'> | null;
    category?: Pick<PortfolioCategory, 'id' | 'name'> | null;
    images?: PortfolioImage[];
};
