<?php

namespace App\Enums;

enum ProjectCategory: string
{
    case Desktop = 'desktop';
    case Web = 'web';
    case Saas = 'saas';

    public function label(): string
    {
        return match ($this) {
            self::Desktop => 'Sistema Desktop',
            self::Web => 'Site',
            self::Saas => 'SaaS',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Desktop => 'Desktop',
            self::Web => 'Web',
            self::Saas => 'SaaS',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Desktop => 'monitor',
            self::Web => 'globe',
            self::Saas => 'cloud',
        };
    }

    public function accent(): string
    {
        return match ($this) {
            self::Desktop => 'violet',
            self::Web => 'cyan',
            self::Saas => 'emerald',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
            ],
            self::cases(),
        );
    }
}
