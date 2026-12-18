<?php

namespace App\Orchid;

use Orchid\Support\Facades\Dashboard;

final class PermissionInput
{
    /** Orchid кодирует имена с точками в base64 при формировании группы флажков. */
    public static function decode(array $input): array
    {
        $allowed = Dashboard::getAllowAllPermission();

        return collect($input)->mapWithKeys(function ($value, $key) use ($allowed) {
            $permission = base64_decode($key, true);

            return $permission && $allowed->has($permission) ? [$permission => (bool) $value] : [];
        })->all();
    }
}
