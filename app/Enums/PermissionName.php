<?php

namespace App\Enums;

enum PermissionName: string
{
    case ActivitiesView = 'activities.view';
    case ActivitiesCreate = 'activities.create';
    case ActivitiesUpdate = 'activities.update';
    case ActivitiesDelete = 'activities.delete';

    case SessionsView = 'sessions.view';
    case SessionsCreate = 'sessions.create';
    case SessionsUpdate = 'sessions.update';
    case SessionsDelete = 'sessions.delete';

    case TicketTypesView = 'ticket_types.view';
    case TicketTypesCreate = 'ticket_types.create';
    case TicketTypesUpdate = 'ticket_types.update';
    case TicketTypesDelete = 'ticket_types.delete';
    case TicketValidationDevicesManage = 'ticket_validation_devices.manage';

    case SessionTicketTypesView = 'session_ticket_types.view';
    case SessionTicketTypesCreate = 'session_ticket_types.create';
    case SessionTicketTypesUpdate = 'session_ticket_types.update';
    case SessionTicketTypesDelete = 'session_ticket_types.delete';

    case ReservationsView = 'reservations.view';
    case ReservationsCreate = 'reservations.create';
    case ReservationsUpdate = 'reservations.update';
    case ReservationsCancel = 'reservations.cancel';

    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersCancel = 'orders.cancel';
    case OrdersRefund = 'orders.refund';

    case TicketsView = 'tickets.view';
    case TicketsIssue = 'tickets.issue';
    case TicketsTransfer = 'tickets.transfer';
    case TicketsValidate = 'tickets.validate';
    case TicketsCancel = 'tickets.cancel';

    case VenuesView = 'venues.view';
    case VenuesCreate = 'venues.create';
    case VenuesUpdate = 'venues.update';
    case VenuesDelete = 'venues.delete';

    case UsersView = 'users.view';
    case UsersManage = 'users.manage';

    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';

    case BillingView = 'billing.view';
    case BillingManage = 'billing.manage';

    case ReportsView = 'reports.view';
    case AuditLogsView = 'audit_logs.view';

    case FeeTypesView = 'fee_types.view';
    case FeeTypesCreate = 'fee_types.create';
    case FeeTypesUpdate = 'fee_types.update';
    case FeeTypesDelete = 'fee_types.delete';

    case LegalDocumentsView = 'legal_documents.view';
    case LegalDocumentsCreate = 'legal_documents.create';
    case LegalDocumentsUpdate = 'legal_documents.update';
    case LegalDocumentsDelete = 'legal_documents.delete';

    case UserConsentsView = 'user_consents.view';
    case UserConsentsCreate = 'user_consents.create';
    case UserConsentsRevoke = 'user_consents.revoke';
}