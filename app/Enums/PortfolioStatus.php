<?php

namespace App\Enums;

enum PortfolioStatus: string
{
    case Available = 'available';
    case InDevelopment = 'in_development';
    case Planned = 'planned';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',
            self::InDevelopment => 'Em desenvolvimento',
            self::Planned => 'Planejado',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            self::cases(),
        );
    }
}
