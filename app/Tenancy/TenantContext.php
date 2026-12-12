<?php

namespace App\Tenancy;

use App\Models\Entity;
use Illuminate\Auth\Access\AuthorizationException;
use LogicException;

// NOTA: Esta clase TenantContext es el "cerebro" o servicio central que almacena y gestiona el inquilino (tenant) actual durante toda la petición HTTP en memoria, pero no le estamos metiendo lógica de permisos/roles. Esa separación es importante.
class TenantContext                             
{
    private ?Entity $entity = null;         // Mantiene una variable privada que guarda la entidad (tenant) activa para esa petición concreta.

    public function set(Entity $entity): void   // Guarda la entidad actual.
    {
        $this->entity = $entity;
    }

    public function clear(): void       // Borra la entidad (la vuelve a null), útil para limpiar la memoria al finalizar.
    {
        $this->entity = null;
    }

    public function has(): bool     // Devuelve true si hay un tenant cargado o false si no.
    {
        return $this->entity !== null;
    }

    public function id(): int       // id() y entity(): Devuelven el ID o el objeto completo de la entidad actual. Si intentas llamarlos sin que haya un tenant inicializado, lanzan una excepción de tipo LogicException
    {
        if ($this->entity === null) {
            throw new LogicException('No tenant has been initialized.');
        }

        return $this->entity->getKey();
    }

    public function entity(): Entity
    {
        if ($this->entity === null) {
            throw new LogicException('No tenant has been initialized.');
        }

        return $this->entity;
    }

    public function ensureAccess(?int $userId, bool $isPlatformAdmin = false): void     // Es la función encargada de verificar si el usuario tiene derecho a ver este tenant:
    {
        if ($this->entity === null) {
            throw new LogicException('No tenant has been initialized.');
        }

        if ($isPlatformAdmin) {                     // Si el usuario es administrador de la plataforma ($isPlatformAdmin), le da acceso directo.
            return;
        }

        if ($userId === null) {                     // Si no hay usuario autenticado, bloquea el acceso lanzando una excepción de autorización.
            throw new AuthorizationException();
        }

        $isMember = $this->entity                   //Si es un usuario normal, consulta la base de datos a través de la relación de Eloquent (users()) para comprobar si el usuario pertenece a esa entidad y su estado en la tabla pivote es active. Si no es miembro activo, deniega el acceso.
            ->users()
            ->whereKey($userId)
            ->wherePivot('status', 'active')
            ->exists();

        if (! $isMember) {
            throw new AuthorizationException(
                'You do not have access to this entity.'
            );
        }
    }
}

