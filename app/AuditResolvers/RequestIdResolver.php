<?php

namespace App\AuditResolvers;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

class RequestIdResolver implements Resolver
{
    // Este archivo sirve para rastrear de qué solicitud web específica proviene cada acción auditada, permitiendo correlacionar los cambios en la base de datos con una petición HTTP concreta en los logs del servidor.
    public static function resolve(
        Auditable $auditable = null,
    ): ?string {
        if (! app()->bound('request')) {
            return null;
        }

        $request = Request::instance();

        $requestId = $request->attributes->get(
            'request_id',
        );

        if (is_string($requestId) && $requestId !== '') {
            return $requestId;
        }

        $requestId = $request->header('X-Request-ID');

        if (
            ! is_string($requestId)
            || $requestId === ''
        ) {
            $requestId = (string) Str::uuid();
        }

        $requestId = substr(
            $requestId,
            0,
            100,
        );

        return $requestId;
    }
}