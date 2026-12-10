<?php

namespace App\Enums;

/**
 * What an account can do.
 *
 * - Customer: shops.
 * - Picker: shops, and uses the picking pages.
 * - Admin: shops, and uses every admin page: picking, products, analytics and accounts.
 *
 * Staff pages are also limited to the IP addresses in ADMIN_ALLOWED_IPS (config/admin.php).
 */
enum UserRole: string
{
    case Customer = 'customer';
    case Picker = 'picker';
    case Admin = 'admin';

    /**
     * Pickers and admins: the roles that use the factory pages.
     */
    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }

    /**
     * How the role reads in a sentence, e.g. "is now a picker".
     */
    public function label(): string
    {
        return match ($this) {
            self::Customer => 'a customer',
            self::Picker => 'a picker',
            self::Admin => 'an admin',
        };
    }
}
