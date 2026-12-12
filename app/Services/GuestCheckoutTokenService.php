<?php

namespace App\Services;

use Illuminate\Support\Str;

class GuestCheckoutTokenService
{
    /**
     * @return array{plain: string, hash: string}
     */
    public function issue(): array
    {
        $plain = Str::random(64);

        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
        ];
    }

    public function matches(
        ?string $plain,
        ?string $hash,
    ): bool {
        if (
            blank($plain)
            || blank($hash)
        ) {
            return false;
        }

        return hash_equals(
            $hash,
            hash('sha256', $plain),
        );
    }

    public function assertMatches(
        ?string $plain,
        ?string $hash,
    ): void {
        abort_unless(
            $this->matches($plain, $hash),
            404,
        );
    }
}

/// Servicio para el token temporal de usuario no autenticado
/// Uso 404 para un token incorrecto para no revelar si el recurso realmente existe.