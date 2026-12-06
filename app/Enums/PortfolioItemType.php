<?php

namespace App\Enums;

enum PortfolioItemType: string
{
    case Product = 'product';
    case Module = 'module';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produto',
            self::Module => 'Módulo',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            self::cases(),
        );
    }
}
