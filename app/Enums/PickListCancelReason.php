<?php

namespace App\Enums;

/**
 * Why a pick list was cancelled before it was finished. Asked for every time one is cancelled.
 */
enum PickListCancelReason: string
{
    case StartedByMistake = 'started_by_mistake';
    case ShiftEnded = 'shift_ended';
    case StockProblem = 'stock_problem';
    case Other = 'other';

    /**
     * How the reason reads on the cancel form.
     */
    public function label(): string
    {
        return match ($this) {
            self::StartedByMistake => 'Started by mistake',
            self::ShiftEnded => 'Shift ended or picker had to stop',
            self::StockProblem => 'Stock missing or damaged',
            self::Other => 'Other',
        };
    }

    /**
     * Every reason as value and label, for the cancel form.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $reason) => ['value' => $reason->value, 'label' => $reason->label()], self::cases());
    }
}
