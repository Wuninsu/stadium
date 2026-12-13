<?php

namespace App\Support;

use App\Models\User;

final class AdminAccess
{
    public static function allows(?User $user, string $area): bool
    {
        if (! $user || $user->role === 'customer') {
            return false;
        }

        if ($user->access_level === 'full') {
            return true;
        }

        return match ($user->access_level) {
            'bookings_only' => in_array($area, ['bookings', 'tickets'], true),
            'facilities_only' => $area === 'facilities',
            default => false,
        };
    }

    public static function landingRoute(?User $user): string
    {
        if (! $user || $user->role === 'customer') {
            return 'home';
        }

        return match ($user->access_level) {
            'full' => 'admin',
            'bookings_only' => 'admin.bookings',
            'facilities_only' => 'admin.facilities',
            default => 'home',
        };
    }
}
