<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ModuleAccess
{
    public const MODULES = [
        'dashboard' => 'Dashboard',
        'maintenance_complaints' => 'Maintenance Complaints',
        'neighbourhood_complaint' => 'Homeowner Complaints',
        'job_order' => 'Job Order',
        'inventory' => 'Inventory',
        'reports' => 'Reports',
        'monthly_fee' => 'Homeowners Fee',
        'user_management' => 'User Management',
        'announcements' => 'Announcements',
        'building_management' => 'Building Management',
    ];

    public const ROUTES = [
        'dashboard' => 'dashboard',
        'maintenance_complaints' => 'complaints.index',
        'neighbourhood_complaint' => 'neighbourhood-complaints.index',
        'job_order' => 'jobs.index',
        'inventory' => 'inventory.index',
        'reports' => 'reports.index',
        'monthly_fee' => 'monthly-fees.index',
        'user_management' => 'users.index',
        'announcements' => 'announcements.index',
        'building_management' => 'buildings.index',
    ];

    private const DEFAULTS = [
        'admin' => ['dashboard', 'maintenance_complaints', 'job_order', 'reports', 'user_management', 'announcements', 'building_management'],
        'president' => ['dashboard', 'neighbourhood_complaint', 'monthly_fee', 'user_management', 'announcements', 'building_management'],
        'homeowner' => ['dashboard', 'maintenance_complaints', 'neighbourhood_complaint', 'monthly_fee', 'announcements'],
        'maintenance' => ['job_order'],
        'inventory' => ['inventory'],
    ];

    public static function keys(): array
    {
        return array_keys(self::MODULES);
    }

    public static function defaultsFor(string $role): array
    {
        $enabled = self::DEFAULTS[$role] ?? [];

        return self::enforceFor($role, array_replace(array_fill_keys(self::keys(), false), array_fill_keys($enabled, true)));
    }

    public static function requiredFor(string $role): array
    {
        return match ($role) {
            'admin' => array_fill_keys(self::keys(), true),
            'president' => ['user_management' => true],
            'homeowner' => ['dashboard' => true],
            default => [],
        };
    }

    public static function enforceFor(string $role, array $values): array
    {
        $values = array_replace($values, self::requiredFor($role));

        // Presidents manage homeowner complaints, but maintenance complaints
        // are reserved for the maintenance/admin workflow.
        if ($role === 'president') {
            $values['maintenance_complaints'] = false;
        }

        return $values;
    }

    public static function ensureFor(User $user): object
    {
        $access = DB::table('user_access')->where('user_id', $user->id)->first();
        if ($access) {
            return (object) self::enforceFor($user->role, (array) $access);
        }

        DB::table('user_access')->insert([
            'user_id' => $user->id,
            ...self::defaultsFor($user->role),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('user_access')->where('user_id', $user->id)->first();
    }

    public static function firstRoute(User $user): string
    {
        $access = self::ensureFor($user);
        foreach (self::ROUTES as $module => $route) {
            if ($access->{$module}) {
                return $route;
            }
        }

        return 'no-access';
    }
}
