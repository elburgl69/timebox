<?php

namespace App\Enums;

/**
 * The statuses a focus item can have (requirement 2.2).
 */
enum FocusStatus: string
{
    case Open = 'open';
    case OnHold = 'on_hold';
    case AwaitingExternalInput = 'awaiting_external_input';
    case Closed = 'closed';

    /**
     * The status's name in the current language.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('Open'),
            self::OnHold => __('On hold'),
            self::AwaitingExternalInput => __('Awaiting external input'),
            self::Closed => __('Closed'),
        };
    }

    /**
     * The statuses for the focus item dialog's select.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
