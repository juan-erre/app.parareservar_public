<?php

namespace App\Enums;

enum PlanStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Inactive => 'Inactivo',
            self::Retired => 'En retirada',
        };
    }

    /** Crea un array que puede utilizarse para construir un selector en un formulario de Laravel o en un panel de administración.
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}