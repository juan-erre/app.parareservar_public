<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class UpdateOwnProfileService
{
    public function execute(User $user, array $data): User
    {
        // El servicio solo admite los campos del perfil propio.
        $data = array_intersect_key(
            $data,
            array_flip(['phone', 'photo']),
        );

        $photoProvided = array_key_exists('photo', $data);
        $photo = $data['photo'] ?? null;

        $disk = Storage::disk('public');
        $oldPhoto = $user->photo;
        $newPhoto = null;
        $newPhotoWasUploadedHere = false;

        if ($photo instanceof UploadedFile) {
            // Compatibilidad con clientes que entregan un archivo directamente.
            $newPhoto = $photo->store(
                'imagenes/perfiles',
                'public',
            );

            if ($newPhoto === false) {
                throw new RuntimeException(
                    'No se pudo almacenar la nueva foto.',
                );
            }

            $newPhotoWasUploadedHere = true;
        } elseif ($photoProvided && $photo !== null) {
            // Filament puede haber almacenado ya el archivo y entregar su ruta.
            $expectedPrefix = 'imagenes/perfiles/';

            if (
                ! is_string($photo)
                || ! str_starts_with($photo, $expectedPrefix)
                || str_contains($photo, '..')
                || ! $disk->exists($photo)
            ) {
                throw new InvalidArgumentException(
                    'La foto debe ser un archivo válido.',
                );
            }

            $newPhoto = $photo;
        }

        try {
            if (array_key_exists('phone', $data)) {
                $phone = $data['phone'];

                if (
                    $phone !== null
                    && (
                        ! is_string($phone)
                        || ! preg_match('/^[0-9+\s().-]+$/', $phone)
                    )
                ) {
                    throw new InvalidArgumentException(
                        'El teléfono contiene caracteres no permitidos.',
                    );
                }

                $user->phone = $phone;
            }

            if ($photoProvided) {
                $user->photo = $newPhoto;
            }

            if (! $user->save()) {
                throw new RuntimeException(
                    'No se pudo actualizar el perfil.',
                );
            }
        } catch (Throwable $exception) {
            // Solo borrar el archivo nuevo si este servicio lo subió.
            if ($newPhotoWasUploadedHere && $newPhoto !== null) {
                $disk->delete($newPhoto);
            }

            throw $exception;
        }

        // La imagen anterior se elimina después de guardar correctamente.
        if (
            $photoProvided
            && $oldPhoto
            && $oldPhoto !== $newPhoto
        ) {
            $defaultPhoto = 'imagenes/perfiles/perfil_default.webp';

            if ($oldPhoto !== $defaultPhoto) {
                $disk->delete($oldPhoto);
            }
        }

        return $user->refresh();
    }
}
