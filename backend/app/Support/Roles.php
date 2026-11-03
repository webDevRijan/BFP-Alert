<?php

namespace App\Support;

final class Roles
{
    public const CITIZEN = 'citizen';
    public const BFP_PERSONNEL = 'bfp_personnel';
    public const MUNICIPAL_BFP_ADMINISTRATOR = 'municipal_bfp_administrator';
    public const PROVINCIAL_OPERATIONS_ADMIN = 'provincial_operations_admin';
    public const PROVINCIAL_BFP_ADMINISTRATOR = 'provincial_bfp_administrator';
    public const SYSTEM_ADMINISTRATOR = 'system_administrator';
    /** Source compatibility for older controllers; new records use the municipal value. */
    public const BFP_ADMINISTRATOR = self::MUNICIPAL_BFP_ADMINISTRATOR;

    /** Kept only while old tokens/sessions are being replaced after migration. */
    public const LEGACY_BFP_ADMINISTRATOR = 'bfp_administrator';

    public static function all(): array
    {
        return [
            self::CITIZEN,
            self::BFP_PERSONNEL,
            self::MUNICIPAL_BFP_ADMINISTRATOR,
            self::PROVINCIAL_OPERATIONS_ADMIN,
            self::PROVINCIAL_BFP_ADMINISTRATOR,
            self::SYSTEM_ADMINISTRATOR,
        ];
    }

    public static function labels(): array
    {
        return [
            self::CITIZEN => 'Citizen',
            self::BFP_PERSONNEL => 'BFP Personnel',
            self::MUNICIPAL_BFP_ADMINISTRATOR => 'Municipal/City BFP Administrator',
            self::PROVINCIAL_OPERATIONS_ADMIN => 'Provincial Operations Administrator',
            self::PROVINCIAL_BFP_ADMINISTRATOR => 'Provincial BFP Administrator',
            self::SYSTEM_ADMINISTRATOR => 'System Administrator',
            self::LEGACY_BFP_ADMINISTRATOR => 'Municipal/City BFP Administrator',
        ];
    }

    public static function label(string $role): string
    {
        return self::labels()[$role] ?? 'Unknown Role';
    }

    public static function adminSide(): array
    {
        return [
            self::BFP_PERSONNEL,
            self::MUNICIPAL_BFP_ADMINISTRATOR,
            self::PROVINCIAL_OPERATIONS_ADMIN,
            self::PROVINCIAL_BFP_ADMINISTRATOR,
            self::SYSTEM_ADMINISTRATOR,
        ];
    }

    public static function operational(): array
    {
        return [
            self::BFP_PERSONNEL,
            self::MUNICIPAL_BFP_ADMINISTRATOR,
            self::PROVINCIAL_OPERATIONS_ADMIN,
            self::PROVINCIAL_BFP_ADMINISTRATOR,
        ];
    }

    public static function reportViewers(): array
    {
        return self::operational();
    }

    public static function reportVerifiers(): array
    {
        return [
            self::PROVINCIAL_OPERATIONS_ADMIN,
            self::PROVINCIAL_BFP_ADMINISTRATOR,
        ];
    }

    public static function provincialDispatchers(): array
    {
        return self::reportVerifiers();
    }

    public static function stationManagers(): array
    {
        return [
            self::MUNICIPAL_BFP_ADMINISTRATOR,
            self::PROVINCIAL_BFP_ADMINISTRATOR,
        ];
    }

    public static function manageableBy(string $actorRole): array
    {
        return match ($actorRole) {
            self::MUNICIPAL_BFP_ADMINISTRATOR => [self::BFP_PERSONNEL],
            self::PROVINCIAL_BFP_ADMINISTRATOR => [
                self::PROVINCIAL_OPERATIONS_ADMIN,
                self::MUNICIPAL_BFP_ADMINISTRATOR,
                self::BFP_PERSONNEL,
            ],
            // Technical administrators may create or maintain peer technical
            // accounts, but operational command accounts remain in the BFP
            // chain of authority above.
            self::SYSTEM_ADMINISTRATOR => [self::SYSTEM_ADMINISTRATOR],
            default => [],
        };
    }

    public static function permissions(string $role): array
    {
        $account = [
            'profile.manage-own', 'login-history.view-own', 'settings.manage-own',
            'sessions.revoke-own', 'account-data.export-own',
        ];

        return match ($role) {
            self::CITIZEN => array_merge($account, [
                'citizen.dashboard', 'reports.create', 'reports.view-own',
                'reports.manage-drafts', 'nearby-alerts.receive',
                'announcements.interact', 'chatbot.use', 'account-deletion.request',
            ]),
            self::BFP_PERSONNEL => array_merge($account, [
                'admin.dashboard', 'reports.view-operational', 'incidents.view',
                'incidents.update-assigned', 'stations.view-readiness',
                'communications.use', 'analytics.view', 'maps.view', 'notifications.view',
                'records.view',
            ]),
            self::MUNICIPAL_BFP_ADMINISTRATOR => array_merge($account, [
                'admin.dashboard', 'reports.view-operational', 'reports.encode-manual', 'incidents.view',
                'station.assignments.accept', 'station.responses.compose',
                'station.personnel.manage', 'station.trucks.manage',
                'station.resources.manage', 'stations.view-readiness',
                'communications.use', 'analytics.view', 'maps.view', 'notifications.view',
                'records.view',
                'announcements.manage-local', 'settings.manage-operational',
            ]),
            self::PROVINCIAL_OPERATIONS_ADMIN => array_merge($account, [
                'admin.dashboard', 'reports.view-operational', 'reports.claim',
                'reports.verify', 'reports.reject', 'reports.request-information',
                'reports.merge', 'reports.encode-manual', 'incidents.view',
                'dispatch.claim', 'dispatch.assign-stations',
                'dispatch.advisor.use', 'stations.view-readiness',
                'communications.use-province', 'analytics.view', 'maps.view', 'notifications.view',
                'records.view',
            ]),
            self::PROVINCIAL_BFP_ADMINISTRATOR => array_merge($account, [
                'admin.dashboard', 'reports.view-operational', 'reports.claim',
                'reports.verify', 'reports.reject', 'reports.request-information',
                'reports.merge', 'reports.encode-manual', 'reports.take-over',
                'incidents.view', 'dispatch.claim', 'dispatch.assign-stations',
                'dispatch.advisor.use', 'dispatch.take-over',
                'stations.manage-province', 'stations.view-readiness',
                'operations-admins.manage', 'municipal-admins.designate',
                'communications.use-province', 'announcements.manage',
                'analytics.view', 'logs.view-operational',
                'records.view',
                'settings.manage-operational', 'maps.view', 'notifications.view',
            ]),
            self::SYSTEM_ADMINISTRATOR => array_merge($account, [
                'users.manage-technical', 'logs.view-all', 'settings.manage-system',
                'integrations.manage', 'backups.manage', 'security.manage',
            ]),
            default => [],
        };
    }
}
