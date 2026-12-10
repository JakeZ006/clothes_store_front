<?php

namespace App\Enums;

/**
 * How worried to be about an order in a pigeonhole whose missing garments are out of stock, so
 * it may never fill. Shown on the consolidation grid: a yellow border for a warning, red for
 * danger.
 */
enum StockAlert: string
{
    /** One garment is out of stock. */
    case Warning = 'warning';

    /** Two or more are, or every garment of the order (for a single garment, that's one). */
    case Danger = 'danger';

    /**
     * The alert for an order of $total garments with $outOfStock of them out of stock, or null
     * when none are.
     */
    public static function for(int $outOfStock, int $total): ?self
    {
        return match (true) {
            $outOfStock <= 0 => null,
            $outOfStock >= 2, $outOfStock >= $total => self::Danger,
            default => self::Warning,
        };
    }
}
