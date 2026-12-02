<?php
namespace App\Support;

use App\Models\User;

/** Sidebar map ordered like the clinical workflow. Each item is shown only if the user passes its ability gate. */
class Navigation
{
    public const GROUPS = [
        null => [
            ['dashboard', 'dashboard', 'dashboard', 'dashboard.view'],
        ],
        'clinical' => [
            ['appointments', 'appointments', 'calendar', 'appointments.view'],
            ['patients', 'patients', 'users', 'patients.view'],
            ['consultation', 'consultation', 'stethoscope', 'consultation.access'],
            ['lab', 'lab', 'flask', 'lab.view'],
        ],
        'operations' => [
            ['doctors', 'doctors', 'building', 'catalog.view'],
            ['inventory', 'inventory', 'package', 'inventory.view'],
        ],
        'finance' => [
            ['billing', 'billing', 'receipt', 'billing.view'],
            ['insurance', 'insurance', 'shield-check', 'insurance.view'],
            ['treasury', 'treasury', 'wallet', 'treasury.manage'],
            ['reports', 'reports', 'chart', 'reports.view'],
        ],
        'admin' => [
            ['users', 'users', 'user-cog', 'users.manage'],
            ['settings', 'settings', 'settings', 'settings.manage'],
        ],
    ];

    /** @return array<string, array<int, array{0:string,1:string,2:string,3:string}>> */
    public static function for(User $user): array
    {
        $out = [];
        foreach (self::GROUPS as $group => $items) {
            $visible = array_values(array_filter($items, fn ($i) => $user->can($i[3])));
            if ($visible) {
                $out[(string) $group] = $visible;
            }
        }

        return $out;
    }
}
