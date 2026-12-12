<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Models\Entity;
use App\Tenancy\TenantContext;

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\Auth\AccountActivationController;
use App\Http\Controllers\Api\V1\Auth\EntityInvitationAcceptanceController;

use App\Http\Controllers\Api\V1\Tenant\ActivityCategoryController;
use App\Http\Controllers\Api\V1\Tenant\ActivityController;
use App\Http\Controllers\Api\V1\Tenant\ActivitySessionController;
use App\Http\Controllers\Api\V1\Tenant\EntityMemberController;
use App\Http\Controllers\Api\V1\Tenant\EntitySettingController;
use App\Http\Controllers\Api\V1\Tenant\FeeTypeController;
use App\Http\Controllers\Api\V1\Tenant\SeatController;
use App\Http\Controllers\Api\V1\Tenant\SessionSeatController;
use App\Http\Controllers\Api\V1\Tenant\SessionTicketTypeController;
use App\Http\Controllers\Api\V1\Tenant\SubscriptionController;
use App\Http\Controllers\Api\V1\Tenant\TicketTypeController;
use App\Http\Controllers\Api\V1\Tenant\TicketValidationController;
use App\Http\Controllers\Api\V1\Tenant\TicketValidationDeviceController;
use App\Http\Controllers\Api\V1\Tenant\VenueController;
use App\Http\Controllers\Api\V1\Tenant\VenueSectionController;
use App\Http\Controllers\Api\V1\Tenant\EntityInvitationController as TenantEntityInvitationController;

use App\Http\Controllers\Api\V1\Buyer\NotificationController;
use App\Http\Controllers\Api\V1\Buyer\OrderController;
use App\Http\Controllers\Api\V1\Buyer\PaymentController;
use App\Http\Controllers\Api\V1\Buyer\RefundController;
use App\Http\Controllers\Api\V1\Buyer\ReservationController;
use App\Http\Controllers\Api\V1\Buyer\TicketController;
use App\Http\Controllers\Api\V1\Buyer\TicketTransferController;
use App\Http\Controllers\Api\V1\Buyer\UserConsentController;

use App\Http\Controllers\Api\V1\Shared\LegalDocumentController;
use App\Http\Controllers\Api\V1\Shared\TicketRefundRequestController;

use App\Http\Controllers\Api\V1\Webhooks\PaymentWebhookController;

use App\Http\Requests\Api\V1\Shared\AcceptEntityInvitationRequest;

use App\Http\Controllers\Api\V1\Buyer\PreEntityController;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Todas las rutas de la API quedan bajo /api/v1/...
|
*/

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | WEBHOOKS DE PAGOS (COMUNICACION EXTERNA CON EL PROVEEDOR DE PAGOS). [SIN MIDDLEWARE] 
    |--------------------------------------------------------------------------
    */

    // Recibe confirmaciones/notificaciones del proveedor de pagos.
    // No utiliza Sanctum porque la autenticación la realiza el propio proveedor.
    Route::post(
        '/webhooks/{provider}',
        [PaymentWebhookController::class, 'handle'],
    );



    /*
    |--------------------------------------------------------------------------
    | RUTAS PARA COMPRADOR NO REGISTRADO [NO NECESITAN AUTENTICACION, PERO QUE IGUALMENTE ASOCIAN AL USUARIO (EMAIL) Y TENANT]
    |--------------------------------------------------------------------------
    |
    | optional-auth permite:
    |
    | - comprador autenticado
    | - comprador invitado
    |
    */

    // Para este caso, un invitado podrá continuar con el checkout pero si es un usuario autenticado cuya cuenta esté inactiva o bloqueada recibirá un 403.
    Route::middleware([
            'optional-auth',
            'account.active',
        ])
        ->scopeBindings()
        ->group(function () {

            // RESERVA: Crea una reserva temporal.
            Route::post(
                'entities/{entity}/activities/{activity}/sessions/{session}/reservations',
                [ReservationController::class, 'store'],
            );

            // PEDIDO: Convierte una reserva en un pedido.
            Route::post(
                'entities/{entity}/activities/{activity}/sessions/{session}/reservations/{reservation}/order',
                [OrderController::class, 'store'],
            );

            // PAGO: Crea un intento de pago para un pedido pendiente.
            Route::post(
                'entities/{entity}/orders/{order}/payments',
                [PaymentController::class, 'store'],
            );

            // TICKET: Emite una entrada
            Route::get(
                'entities/{entity}/orders/{order}/tickets',
                [TicketController::class, 'guestIndex'],
            )->withoutScopedBindings();
    });


    /*
    |--------------------------------------------------------------------------
    | USUARIOS REGISTRADOS
    |--------------------------------------------------------------------------
    */


        /*
        |--------------------------------------------------------------------------
        | AUTENTICACIÓN PARA TODOS LOS USUARIOS.  [SI UTILIZA LA API] [SIN MIDDLEWARE] 
        |--------------------------------------------------------------------------
        */

        // Registro de usuarios (Para usuarios con tenant o sin tenant, pero no platform_admin)
        Route::post(
            '/auth/register',
            [AuthController::class, 'register'],
        )->middleware([
            'throttle:api-login',
            'optional-auth',            // Se utiliza para detectar si un usuario presenta un token válido (interesa para detectar un platform_admin)
        ]);

        // Inicia sesión y devuelve las credenciales necesarias para autenticarse.
        Route::post(
            '/auth/login',
            [AuthController::class, 'login'],
        )->middleware('throttle:api-login');

        // Ruta para reacctivacion de cuenta tras confirmar email + inicio de sesion 
        Route::get('/auth/activation/{user}/{hash}', [AccountActivationController::class, 'confirm'],
        )
        ->name('api.v1.auth.account-activation.confirm');
        
        // Rutas de invitacion a una entidad
        Route::post(
            '/invitations/lookup',
            [EntityInvitationAcceptanceController::class, 'show'],
        )->middleware('throttle:10,1');


        /*
        |--------------------------------------------------------------------------
        | GESTION DEL PROPIO USUARIO LOGEADO.  [SI UTILIZA LA API]
        |--------------------------------------------------------------------------
        */

        // account.active es un middeware que impide acceso a usuarios con cuentas inactivas o bloqueadas
        Route::middleware([
            'auth:sanctum',
            'account.active',
        ])->group(function () {

            // Consultar la propia cuenta.
            Route::get('/auth/me', [ProfileController::class, 'show']);

            // Actualizar los datos de la propia cuenta.
            Route::patch('/auth/me', [ProfileController::class, 'update']);

            // Cambiar la contraseña propia.
            Route::put('/auth/me/password', [ProfileController::class, 'updatePassword']);

            // Ruta para aceptar invitacion 
            Route::post('/invitations/accept',[EntityInvitationAcceptanceController::class, 'accept']);

            // Eliminar la propia cuenta mediante soft delete.
            Route::delete('/auth/me', [ProfileController::class, 'destroy']);
        
            // Cierra la sesión del usuario autenticado.
            Route::post('/auth/logout', [AuthController::class, 'logout']);
        
        
            /*
            |--------------------------------------------------------------------------
            | SOLICITUDES DE REGISTRO DE ENTIDADES
            |--------------------------------------------------------------------------
            |
            | Un usuario registrado puede presentar varias solicitudes
            | y consultar exclusivamente las que él mismo ha presentado.
            |
            | No se establece TenantContext ni se concede acceso a entidades.
            |
            */

            Route::middleware([
                'prevent.platform.admin.api.management',
            ])->group(function () {

                // Lista las solicitudes propias.
                Route::get(
                    '/pre-entities',
                    [PreEntityController::class, 'index'],
                );

                // Presenta una nueva solicitud.
                Route::post(
                    '/pre-entities',
                    [PreEntityController::class, 'store'],
                );

                // Consulta una solicitud propia.
                Route::get(
                    '/pre-entities/{preEntity}',
                    [PreEntityController::class, 'show'],
                )->whereNumber('preEntity');
            });
        
        });


        Route::middleware([
                'auth:sanctum',
                'account.active',
            ])
            ->scopeBindings()
            ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | CONSENTIMIENTOS DEL USUARIO. [SI UTILIZA LA API]
            |--------------------------------------------------------------------------
            */

            // Lista los consentimientos del usuario autenticado.
            Route::get(
                '/consents',
                [UserConsentController::class, 'index'],
            );

            // Registra un consentimiento.
            Route::post(
                '/consents',
                [UserConsentController::class, 'store'],
            );

            // Consulta un consentimiento propio.
            Route::get(
                '/consents/{userConsent}',
                [UserConsentController::class, 'show'],
            );

            // Revoca un consentimiento propio.
            Route::post(
                '/consents/{userConsent}/revoke',
                [UserConsentController::class, 'revoke'],
            );


            /*
            |--------------------------------------------------------------------------
            | NOTIFICACIONES DEL USUARIO.  [SI UTILIZA LA API]
            |--------------------------------------------------------------------------
            */

            // Lista las notificaciones del usuario.
            Route::get(
                '/notifications',
                [NotificationController::class, 'index'],
            );

            // Consulta una notificación.
            Route::get(
                '/notifications/{notification}',
                [NotificationController::class, 'show'],
            );

            // Marca una notificación como leída.
            Route::post(
                '/notifications/{notification}/read',
                [NotificationController::class, 'markAsRead'],
            );

            // Marca todas las notificaciones como leídas.
            Route::post(
                '/notifications/read-all',
                [NotificationController::class, 'markAllAsRead'],
            );
            
    

            /*
            |--------------------------------------------------------------------------
            | COMPRAS DE USUARIOS REGISTRADOS [REQUIEREN AUTENTICACION Y ASOCIAN AL USUARIO Y TENANT]
            |--------------------------------------------------------------------------
            |
            | Usuario autenticado que realiza reservas y gestiona sus compras,
            | pero sin establecer un TenantContext.
            |
            */

                /*
                |--------------------------------------------------------------------------
                | RESERVAS
                |--------------------------------------------------------------------------
                */

                // Historial global de reservas del comprador autenticado.
                Route::get(
                    '/reservations',
                    [ReservationController::class, 'index'],
                )->name('api.v1.reservations.index');

                // Historial de reservas propias dentro de una entidad.
                Route::get(
                    'entities/{entity}/reservations',
                    [ReservationController::class, 'entityIndex'],
                );

                // Consulta una reserva propia.
                Route::get(
                    'entities/{entity}/activities/{activity}/sessions/{session}/reservations/{reservation}',
                    [ReservationController::class, 'show'],
                );

                // Cancela una reserva propia.
                // DELETE representa cancelación lógica, no borrado físico.
                Route::delete(
                    'entities/{entity}/activities/{activity}/sessions/{session}/reservations/{reservation}',
                    [ReservationController::class, 'destroy'],
                );


                /*
                |--------------------------------------------------------------------------
                | PAGOS
                |--------------------------------------------------------------------------
                */

                // Solicita un reembolso económico asociado a un pago.
                Route::post(
                    'entities/{entity}/orders/{order}/payments/{payment}/refunds',
                    [RefundController::class, 'store'],
                );

                // Consulta un reembolso concreto.
                Route::get(
                    'entities/{entity}/orders/{order}/refunds/{refund}',
                    [RefundController::class, 'show'],
                );

                // Cancela un reembolso pendiente.
                Route::post(
                    'entities/{entity}/orders/{order}/refunds/{refund}/cancel',
                    [RefundController::class, 'cancel'],
                );


                /*
                |--------------------------------------------------------------------------
                | TICKETS DEL COMPRADOR
                |--------------------------------------------------------------------------
                */

                // Lista los tickets del usuario.
                Route::get(
                    '/entities/{entity}/tickets',
                    [TicketController::class, 'index'],
                )->name('api.v1.entities.tickets.index');

                // Consulta un ticket propio.
                Route::get(
                    '/entities/{entity}/tickets/{ticket}',
                    [TicketController::class, 'show'],
                )->name('api.v1.entities.tickets.show');


                /*
                |--------------------------------------------------------------------------
                | TRANSFERENCIAS DE TICKETS (PERMITE GESTIONAR LA TRANSFERENCIA DE UNA ENTRADA A OTRO USUARIO)
                |--------------------------------------------------------------------------
                */

                // Lista las transferencias de un ticket.
                Route::get(
                    'entities/{entity}/tickets/{ticket}/transfers',
                    [TicketTransferController::class, 'index'],
                )->name('api.v1.entities.tickets.transfers.index');

                // Inicia una transferencia.
                Route::post(
                    'entities/{entity}/tickets/{ticket}/transfers',
                    [TicketTransferController::class, 'store'],
                )->name('api.v1.entities.tickets.transfers.store');

                // Acepta una transferencia recibida.
                Route::post(
                    'entities/{entity}/tickets/{ticket}/transfers/{transfer}/accept',
                    [TicketTransferController::class, 'accept'],
                )->name('api.v1.entities.tickets.transfers.accept');

                // Rechaza una transferencia recibida.
                Route::post(
                    'entities/{entity}/tickets/{ticket}/transfers/{transfer}/reject',
                    [TicketTransferController::class, 'reject'],
                )->name('api.v1.entities.tickets.transfers.reject');

                // Cancela una transferencia iniciada.
                Route::post(
                    'entities/{entity}/tickets/{ticket}/transfers/{transfer}/cancel',
                    [TicketTransferController::class, 'cancel'],
                )->name('api.v1.entities.tickets.transfers.cancel');


                /*
                |--------------------------------------------------------------------------
                | SOLICITUDES DE REEMBOLSO DE TICKETS
                |--------------------------------------------------------------------------
                */

                // Solicita al tenant el reembolso de un ticket.
                Route::post(
                    'entities/{entity}/tickets/{ticket}/refund-requests',
                    [TicketRefundRequestController::class, 'store'],
                );
        });



    /*
    |--------------------------------------------------------------------------
    | ÁREA TENANT
    |--------------------------------------------------------------------------
    |
    | Usuario autenticado que trabaja dentro de una entidad.
    |
    | - auth:sanctum -> usuario autenticado.
    | - tenant -> establece y valida el contexto de la entidad.
    | - scopeBindings() -> los recursos anidados deben pertenecer
    |   al recurso padre indicado en la URL.
    | - Un platform_admin no puede gestionar la entidad desde la API (por el middleware)
    */

    Route::middleware([
            'auth:sanctum',
            'account.active',
            'tenant',
            'prevent.platform.admin.api.management',    
        ])
        ->scopeBindings()
        ->group(function () {


            /*
            |--------------------------------------------------------------------------
            | DATOS DE LA ENTIDAD AUTENTICADA (RUTA SIN CONTROLADOR QUE MUESTRA INFORMACION DIRECTAMENTE).  [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/entities/{entity}/context',
                function (
                    Request $request,
                    Entity $entity,
                ) {
                    return response()->json([
                        'data' => [
                            'user_id' => $request->user()->id,
                            'entity_id' => app(TenantContext::class)->id(),
                            'entity_name' => app(TenantContext::class)->entity()->name,
                            'is_platform_admin' => $request->user()->is_platform_admin,
                        ],
                    ]);
                },
            );

            /*
            |--------------------------------------------------------------------------
            | GESTIÓN DE DATOS DE LA ENTIDAD POR LA PROPIA ENTIDAD. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Lista la configuración de la entidad.
            Route::get(
                '/entities/{entity}/settings',
                [EntitySettingController::class, 'index'],
            );

            // Crea o establece una configuración.
            Route::post(
                '/entities/{entity}/settings',
                [EntitySettingController::class, 'store'],
            );

            // Consulta una configuración concreta.
            Route::get(
                '/entities/{entity}/settings/{setting}',
                [EntitySettingController::class, 'show'],
            );

            // Modifica una configuración existente.
            Route::patch(
                '/entities/{entity}/settings/{setting}',
                [EntitySettingController::class, 'update'],
            );

            /*
            |--------------------------------------------------------------------------
            | MIEMBROS (DEBEN SER USUARIOS REGISTRADOS EN LA PLATAFORMA) PERTENECIENTES A UNA ENTIDAD Y GESTIONADOS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Lista los usuarios pertenecientes a la entidad.
            Route::get(
                '/entities/{entity}/users',
                [EntityMemberController::class, 'index'],
            );

            // Consulta un miembro concreto de la entidad.
            Route::get(
                '/entities/{entity}/users/{user}',
                [EntityMemberController::class, 'show'],
            );

            // Modifica la pertenencia, rol o estado del miembro.
            Route::patch(
                '/entities/{entity}/users/{user}',
                [EntityMemberController::class, 'update'],
            );

            // Elimina la asociacion y rol de un usuario con la entidad (no elimina la cuenta de usuario) 
            Route::delete(
                '/entities/{entity}/users/{user}',
                [EntityMemberController::class, 'destroy'],
            );

            // invitacion de un tenant a un usuario
            Route::post(
                '/entities/{entity}/invitations',
                [TenantEntityInvitationController::class, 'store'],
            );

            // eliminacion de un tenant a un usuario
            Route::delete(
                '/entities/{entity}/invitations/{invitation}',
                [TenantEntityInvitationController::class, 'destroy'],
            )->whereNumber('invitation');


            /*
            |--------------------------------------------------------------------------
            | DOCUMENTOS LEGALES PROPIOS DE LA ENTIDAD Y GESTIONADOS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // CRUD de documentos legales pertenecientes a una entidad.
            // DELETE se utiliza para archivarlos lógicamente.
            Route::apiResource(
                'entities.legal-documents',
                LegalDocumentController::class,
            )->parameters([
                'legal-documents' => 'legalDocument',
            ])->except([
                'create',
                'edit',
            ]);

            /*
            |--------------------------------------------------------------------------
            | SUSCRIPCIONES GESTIONADAS POR PARTE DE LA ENTIDAD. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Consulta y gestiona la suscripción de la entidad.
            Route::apiResource(
                'entities.subscriptions',
                SubscriptionController::class,
            )->only([
                'index',
                'store',
                'show',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | GESTION DE VENUES, VENUES SECTION Y SEAT POR PARTE DE LA ENTIDAD [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Lista los espacios de la entidad.
            Route::get(
                '/entities/{entity}/venues',
                [VenueController::class, 'index'],
            );

            // Crea un espacio.
            Route::post(
                '/entities/{entity}/venues',
                [VenueController::class, 'store'],
            );

            // Consulta un espacio.
            Route::get(
                '/entities/{entity}/venues/{venue}',
                [VenueController::class, 'show'],
            );

            // Modifica un espacio.
            Route::patch(
                '/entities/{entity}/venues/{venue}',
                [VenueController::class, 'update'],
            );

            // Elimina un espacio.
            Route::delete(
                '/entities/{entity}/venues/{venue}',
                [VenueController::class, 'destroy'],
            );

            // VENUE SECTIONS

            // Lista las secciones de un venue.
            Route::get(
                '/entities/{entity}/venues/{venue}/sections',
                [VenueSectionController::class, 'index'],
            );

            // Crea una sección.
            Route::post(
                '/entities/{entity}/venues/{venue}/sections',
                [VenueSectionController::class, 'store'],
            );

            // Consulta una sección.
            Route::get(
                '/entities/{entity}/venues/{venue}/sections/{section}',
                [VenueSectionController::class, 'show'],
            );

            // Modifica una sección.
            Route::patch(
                '/entities/{entity}/venues/{venue}/sections/{section}',
                [VenueSectionController::class, 'update'],
            );

            // Elimina una sección.
            Route::delete(
                '/entities/{entity}/venues/{venue}/sections/{section}',
                [VenueSectionController::class, 'destroy'],
            );

            // SEAT

            // Lista los asientos de una sección.
            Route::get(
                '/entities/{entity}/venues/{venue}/sections/{section}/seats',
                [SeatController::class, 'index'],
            );

            // Crea un asiento.
            Route::post(
                '/entities/{entity}/venues/{venue}/sections/{section}/seats',
                [SeatController::class, 'store'],
            );

            // Consulta un asiento.
            Route::get(
                '/entities/{entity}/venues/{venue}/sections/{section}/seats/{seat}',
                [SeatController::class, 'show'],
            );

            // Modifica un asiento.
            Route::patch(
                '/entities/{entity}/venues/{venue}/sections/{section}/seats/{seat}',
                [SeatController::class, 'update'],
            );

            // Elimina un asiento.
            Route::delete(
                '/entities/{entity}/venues/{venue}/sections/{section}/seats/{seat}',
                [SeatController::class, 'destroy'],
            );

            /*
            |--------------------------------------------------------------------------
            | CATEGORÍAS DE ACTIVIDADES DE UNA ENTIDAD Y GESTIONADAS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Lista las categorías disponibles para la entidad.
            Route::get(
                '/entities/{entity}/activity-categories',
                [ActivityCategoryController::class, 'index'],
            );

            // Crea una categoría propia de la entidad.
            Route::post(
                '/entities/{entity}/activity-categories',
                [ActivityCategoryController::class, 'store'],
            );

            // Consulta una categoría de entidad.
            // No se usa scoped binding porque las categorías globales no pertenecen a Entity.
            Route::get(
                '/entities/{entity}/activity-categories/{category}',
                [ActivityCategoryController::class, 'show'],
            )->withoutScopedBindings();

            // Modifica una categoría de entidad.
            Route::patch(
                '/entities/{entity}/activity-categories/{category}',
                [ActivityCategoryController::class, 'update'],
            )->withoutScopedBindings();

            // Elimina una categoría global o de entidad.
            Route::delete(
                '/entities/{entity}/activity-categories/{category}',
                [ActivityCategoryController::class, 'destroy'],
            )->withoutScopedBindings();

            /*
            |--------------------------------------------------------------------------
            | ACTIVIDADES, SUS SESIONES Y SUS TIPOS DE ENTRADAS DE UNA ENTIDAD Y GESTIONADAS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // CRUD de actividades de la entidad.
            Route::apiResource(
                'entities.activities',
                ActivityController::class,
            );

            // CRUD de sesiones pertenecientes a una actividad.
            Route::apiResource(
                'entities.activities.sessions',
                ActivitySessionController::class,
            );

            // CRUD de tipos de entrada configurados para una sesión.
            Route::apiResource(
                'entities.activities.sessions.session-ticket-types',
                SessionTicketTypeController::class,
            )->parameters([
                'session-ticket-types' => 'sessionTicketType',
            ]);

            // CRUD de tipos de entrada pertenecientes a una entidad.
            Route::apiResource(
                'entities.ticket-types',
                TicketTypeController::class,
            )->parameters([
                'ticket-types' => 'ticketType',
            ]);

            // CRUD de asientos asociados a una sesión.
            Route::apiResource(
                'entities.activities.sessions.session-seats',
                SessionSeatController::class,
            )->parameters([
                'session-seats' => 'sessionSeat',
            ]);

            /*
            |--------------------------------------------------------------------------
            | COMISIONES QUE PUEDE IMPONER LA PROPIA ENTIDAD Y GESTIONADAS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // CRUD de tasas configuradas por la entidad.
            Route::apiResource(
                'entities.fee-types',
                FeeTypeController::class,
            )->parameters([
                'fee-types' => 'feeType',
            ])->except([
                'create',
                'edit',
            ]);

            /*
            |--------------------------------------------------------------------------
            | VALIDACIONES DE ENTRADAS DE UNA ENTIDAD Y GESTIONADAS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Lista, crea, consulta, modifica y elimina dispositivos de validación.
            Route::apiResource(
                'entities.ticket-validation-devices',
                TicketValidationDeviceController::class,
            )->except([
                'create',
                'edit',
            ]);

            // Valida un ticket para una sesión concreta.
            Route::post(
                '/entities/{entity}/activities/{activity}/sessions/{session}/tickets/validate',
                [TicketValidationController::class, 'store'],
            )->name('api.v1.entities.activities.sessions.tickets.validate');

            /*
            |--------------------------------------------------------------------------
            | SOLICITUDES DE REEMBOLSO DE TICKETS DE UNA ENTIDAD Y GESTIONADAS POR ELLA. [SI SE UTILIZA LA API PARA ELLO]
            |--------------------------------------------------------------------------
            */

            // Lista las solicitudes de reembolso de la entidad.
            Route::get(
                '/entities/{entity}/ticket-refund-requests',
                [TicketRefundRequestController::class, 'index'],
            );

            // Aprueba una solicitud de reembolso.
            Route::post(
                '/entities/{entity}/ticket-refund-requests/{ticketRefundRequest}/approve',
                [TicketRefundRequestController::class, 'approve'],
            );

            // Rechaza una solicitud de reembolso.
            Route::post(
                '/entities/{entity}/ticket-refund-requests/{ticketRefundRequest}/reject',
                [TicketRefundRequestController::class, 'reject'],
            );
    });

});

