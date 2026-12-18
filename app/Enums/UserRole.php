<?php

namespace App\Enums;

/**
 * Accounts are created by an admin: there is no public registration.
 * An employee only finds where a drug is cheaper, a chief opens everything except the accounts, an admin opens everything
 * and corrects the prices and names the search finds.
 * The super admin is an admin whose account nobody can deactivate or delete.
 */
enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Chief = 'chief';
    case Employee = 'employee';

    /**
     * The roles a new account may get, from the fewest rights to the most.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Employee, self::Chief, self::Admin];
    }

    public function managesPrices(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin, self::Chief], true);
    }

    public function editsPrices(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }

    public function managesAccounts(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }
}
