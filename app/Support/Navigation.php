<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

class Navigation
{
    private const ADMINS = ['Super Admin', 'Admin'];

    private const APPROVERS = ['Super Admin', 'Supply Chain Manager', 'QA Manager'];

    private const SUPER = ['Super Admin'];

    /**
     * Sidebar groups visible to the user. A null role list means everyone.
     *
     * @return list<array{label: string, items: list<array{label: string, icon: string, url: string, active: bool}>}>
     */
    public static function for(User $user): array
    {
        $temperature = fn (string $resource): array => [
            ['All', 'database', "$resource.index", null],
            ['Pending Review', 'search', "$resource.reviewed", self::APPROVERS],
            ['Pending Acknowledgement', 'check', "$resource.acknowledged", self::APPROVERS],
        ];

        $groups = [
            'Temperature & Humidity' => $temperature('app.temperature-humidities'),
            'Temperature Deviation' => $temperature('app.temperature-deviations'),
            'Master Data' => [
                ['Products', 'package', 'app.products.index', self::ADMINS],
                ['Principals', 'building-2', 'app.principals.index', self::ADMINS],
                ['Carriers', 'incoming', 'app.carriers.index', self::ADMINS],
                ['Locations', 'map-pin', 'app.locations.index', self::ADMINS],
                ['Rooms', 'database', 'app.rooms.index', self::ADMINS],
                ['Departments', 'building-2', 'app.departments.index', self::ADMINS],
                ['Room Temperatures', 'database', 'app.room-temperatures.index', self::ADMINS],
                ['Serial Numbers', 'layers', 'app.serial-numbers.index', self::ADMINS],
            ],
            'Admin Settings' => [
                ['Users', 'user', 'app.users.index', self::ADMINS],
                ['Roles', 'users', 'app.roles.index', self::SUPER],
                ['Permissions', 'settings', 'app.permissions.index', self::SUPER],
                ['Approval Flows', 'check', 'app.approval-flows.index', self::ADMINS],
                ['SAP Connections', 'layers', 'app.sap-connections.index', self::ADMINS],
                ['Notification Settings', 'bell', 'app.notification-settings.index', self::SUPER],
                ['Notification Logs', 'bell', 'app.notification-logs.index', self::ADMINS],
            ],
        ];

        $visible = [];

        foreach ($groups as $label => $entries) {
            $items = [];

            foreach ($entries as [$name, $icon, $route, $roles]) {
                if ($roles !== null && ! $user->hasRole($roles)) {
                    continue;
                }

                // Ported screens are full app.* names; the rest are still Filament resources.
                $routeName = str_starts_with($route, 'app.') ? $route : "filament.dashboard.resources.$route";

                $items[] = [
                    'label' => $name,
                    'icon' => $icon,
                    'url' => route($routeName),
                    'active' => self::isActive($routeName),
                ];
            }

            if ($items !== []) {
                $visible[] = ['label' => $label, 'items' => $items];
            }
        }

        return $visible;
    }

    /** A ported index is also active on its create, view and edit screens, not on its sibling lists. */
    private static function isActive(string $route): bool
    {
        if (! str_starts_with($route, 'app.') || ! str_ends_with($route, '.index')) {
            return request()->routeIs($route);
        }

        $prefix = Str::beforeLast($route, '.');

        return request()->routeIs("$prefix.*") && ! request()->routeIs("$prefix.reviewed", "$prefix.acknowledged");
    }
}
