<?php

namespace App\Filament\Entity\Resources\EntityInvitations\Tables;

use App\Enums\RoleName;
use App\Models\EntityInvitation;
use App\Services\EntityInvitationService;
use App\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EntityInvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query
                    ->where(
                        'entity_id',
                        app(TenantContext::class)->id(),
                    ),
            )
            ->columns([
                TextColumn::make('email')
                    ->label('Email:')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('role')
                    ->label('Rol')
                    ->formatStateUsing(
                        fn (RoleName|string|null $state): string => match ($state) {
                            RoleName::Admin, RoleName::Admin->value => 'Administrador',
                            RoleName::Manager, RoleName::Manager->value => 'Responsable',
                            RoleName::Staff, RoleName::Staff->value => 'Personal',
                            default => (string) $state,
                        },
                    )
                    ->sortable(),

                TextColumn::make('inviter.email')
                    ->label('Invitada por')
                    ->placeholder('Usuario no disponible')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Fecha de envío:')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label('Caduca:')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado:')
                    ->state(
                        fn (EntityInvitation $record): string => match (true) {
                            $record->accepted_at !== null => 'Aceptada',
                            $record->revoked_at !== null => 'Revocada',
                            $record->expires_at === null
                                || $record->expires_at->isPast() => 'Caducada',
                            default => 'Pendiente',
                        },
                    )
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Aceptada' => 'success',
                        'Revocada' => 'danger',
                        'Caducada' => 'gray',
                        'Pendiente' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Rol')
                    ->options([
                        RoleName::Admin->value => 'Administrador',
                        RoleName::Manager->value => 'Responsable',
                        RoleName::Staff->value => 'Personal',
                    ]),

                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'accepted' => 'Aceptada',
                        'revoked' => 'Revocada',
                        'expired' => 'Caducada',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'pending' => $query
                                ->whereNull('accepted_at')
                                ->whereNull('revoked_at')
                                ->where('expires_at', '>', now()),

                            'accepted' => $query
                                ->whereNotNull('accepted_at'),

                            'revoked' => $query
                                ->whereNotNull('revoked_at'),

                            'expired' => $query
                                ->whereNull('accepted_at')
                                ->whereNull('revoked_at')
                                ->where(function (Builder $query): void {
                                    $query
                                        ->whereNull('expires_at')
                                        ->orWhere('expires_at', '<=', now());
                                }),

                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revocar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(
                        fn (EntityInvitation $record): bool =>
                            $record->accepted_at === null
                            && $record->revoked_at === null
                            && $record->expires_at !== null
                            && $record->expires_at->isFuture(),
                    )
                    ->action(function (EntityInvitation $record): void {
                        $actor = Auth::user();

                        if (! $actor) {
                            throw ValidationException::withMessages([
                                'email' => 'Debes iniciar sesión para revocar la invitación.',
                            ]);
                        }

                        $tenantContext = app(TenantContext::class);

                        if (! $tenantContext->has()) {
                            throw ValidationException::withMessages([
                                'email' => 'No hay una entidad activa seleccionada.',
                            ]);
                        }

                        app(EntityInvitationService::class)->revokeForTenant(
                            entity: $tenantContext->entity(),
                            invitationId: (int) $record->getKey(),
                            actor: $actor,
                        );
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Eliminar seleccionadas')
                        ->disabled(),
                ]),
            ]);
    }
}
