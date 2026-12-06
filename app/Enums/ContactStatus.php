<?php

namespace App\Enums;

enum ContactStatus: string
{
    case New = 'new';
    case Read = 'read';
    case InProgress = 'in_progress';
    case Replied = 'replied';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nova',
            self::Read => 'Lida',
            self::InProgress => 'Em atendimento',
            self::Replied => 'Respondida',
            self::Archived => 'Arquivada',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::Read, self::InProgress], true);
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
