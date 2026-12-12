<?php

namespace App\Support;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use InvalidArgumentException;

final class EntityRolePermissions
{
    /**
     * @return array<string, list<string>>
     */
    public static function all(): array
    {
        /*
         * OWNER
         *
         * Todos los permisos explícitamente definidos,
         * incluidos auditoría y facturación.
         */
        $ownerPermissionNames = [
            PermissionName::ActivitiesView->value,
            PermissionName::ActivitiesCreate->value,
            PermissionName::ActivitiesUpdate->value,
            PermissionName::ActivitiesDelete->value,

            PermissionName::SessionsView->value,
            PermissionName::SessionsCreate->value,
            PermissionName::SessionsUpdate->value,
            PermissionName::SessionsDelete->value,

            PermissionName::SessionTicketTypesView->value,
            PermissionName::SessionTicketTypesCreate->value,
            PermissionName::SessionTicketTypesUpdate->value,
            PermissionName::SessionTicketTypesDelete->value,

            PermissionName::TicketTypesView->value,
            PermissionName::TicketTypesCreate->value,
            PermissionName::TicketTypesUpdate->value,
            PermissionName::TicketTypesDelete->value,

            PermissionName::TicketValidationDevicesManage->value,

            PermissionName::ReservationsView->value,
            PermissionName::ReservationsCreate->value,
            PermissionName::ReservationsUpdate->value,
            PermissionName::ReservationsCancel->value,

            PermissionName::OrdersView->value,
            PermissionName::OrdersCreate->value,
            PermissionName::OrdersCancel->value,
            PermissionName::OrdersRefund->value,

            PermissionName::TicketsView->value,
            PermissionName::TicketsIssue->value,
            PermissionName::TicketsTransfer->value,
            PermissionName::TicketsValidate->value,
            PermissionName::TicketsCancel->value,

            PermissionName::VenuesView->value,
            PermissionName::VenuesCreate->value,
            PermissionName::VenuesUpdate->value,
            PermissionName::VenuesDelete->value,

            PermissionName::UsersView->value,
            PermissionName::UsersManage->value,

            PermissionName::SettingsView->value,
            PermissionName::SettingsUpdate->value,

            PermissionName::BillingView->value,
            PermissionName::BillingManage->value,

            PermissionName::ReportsView->value,
            PermissionName::AuditLogsView->value,

            PermissionName::FeeTypesView->value,
            PermissionName::FeeTypesCreate->value,
            PermissionName::FeeTypesUpdate->value,
            PermissionName::FeeTypesDelete->value,

            PermissionName::LegalDocumentsView->value,
            PermissionName::LegalDocumentsCreate->value,
            PermissionName::LegalDocumentsUpdate->value,
            PermissionName::LegalDocumentsDelete->value,

            PermissionName::UserConsentsView->value,
            PermissionName::UserConsentsCreate->value,
            PermissionName::UserConsentsRevoke->value,
        ];

        /*
         * ADMIN
         *
         * Conserva la lista explícita de Owner, excluyendo
         * facturación y auditoría.
         */
        $adminPermissionNames = array_values(array_diff(
            $ownerPermissionNames,
            [
                PermissionName::BillingView->value,
                PermissionName::BillingManage->value,
                PermissionName::AuditLogsView->value,
            ],
        ));

        /*
         * MANAGER
         *
         * Permisos explícitos; no se utilizan prefijos.
         */
        $managerPermissionNames = [
            PermissionName::ActivitiesView->value,
            PermissionName::SessionsView->value,
            PermissionName::SessionTicketTypesView->value,
            PermissionName::TicketTypesView->value,

            PermissionName::ReservationsView->value,
            PermissionName::ReservationsCreate->value,
            PermissionName::ReservationsUpdate->value,
            PermissionName::ReservationsCancel->value,

            PermissionName::OrdersView->value,
            PermissionName::OrdersCreate->value,
            PermissionName::OrdersCancel->value,
            PermissionName::OrdersRefund->value,

            PermissionName::TicketsView->value,
            PermissionName::TicketsIssue->value,
            PermissionName::TicketsTransfer->value,
            PermissionName::TicketsValidate->value,
            PermissionName::TicketsCancel->value,

            PermissionName::TicketValidationDevicesManage->value,

            PermissionName::VenuesView->value,
            PermissionName::ReportsView->value,
        ];

        /*
         * STAFF
         */
        $staffPermissionNames = [
            PermissionName::ActivitiesView->value,
            PermissionName::SessionsView->value,
            PermissionName::SessionTicketTypesView->value,
            PermissionName::TicketTypesView->value,

            PermissionName::ReservationsView->value,

            PermissionName::OrdersView->value,

            PermissionName::TicketsView->value,
            PermissionName::TicketsValidate->value,

            PermissionName::VenuesView->value,
        ];

        return [
            RoleName::Owner->value => $ownerPermissionNames,
            RoleName::Admin->value => $adminPermissionNames,
            RoleName::Manager->value => $managerPermissionNames,
            RoleName::Staff->value => $staffPermissionNames,
        ];
    }

    /**
     * @return list<string>
     */
    public static function forRole(RoleName $role): array
    {
        return self::all()[$role->value]
            ?? throw new InvalidArgumentException(
                "No hay permisos configurados para el rol {$role->value}.",
            );
    }
}
