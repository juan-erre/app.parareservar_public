<?php

namespace App\Filament\Entity\Resources\Activities\Schemas;

use App\Enums\ActiveStatus;
use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        TextInput::make('name_es')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(200),

                        Select::make('category_ids')
                            ->label('Categorías')
                            ->options(fn (): array => ActivityCategory::query()
                                ->where(
                                    'status',
                                    ActiveStatus::Active->value
                                )
                                ->where(
                                    'entity_id',
                                    app(TenantContext::class)->id()
                                )
                                ->orderBy('name_es')
                                ->pluck('name_es', 'id')
                                ->all()
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required()
                            ->minItems(1)
                            ->afterStateHydrated(
                                function (
                                    Select $component,
                                    ?Activity $record,
                                ): void {
                                    if ($record !== null) {
                                        $component->state(
                                            $record->categories()
                                                ->pluck('activity_categories.id')
                                                ->all()
                                        );
                                    }
                                }
                            ),
                    ])
                    ->columns(2),

                Section::make('Configuración')
                    ->schema([
                        Select::make('booking_type')
                            ->label('Frecuencia de la actividad')
                            ->options([
                                BookingType::Session->value => 'Por sesiones',
                                BookingType::SingleEvent->value => 'Evento único',
                            ])
                            ->default(BookingType::Session->value)
                            ->required()
                            ->live()
                            ->disabled(fn (?Activity $record): bool =>
                                $record !== null
                                && $record->sessions()->withTrashed()->exists()
                            ),

                        Select::make('status')
                            ->label('Estado')
                            ->options(function (?Activity $record): array {
                                $options = [
                                    ActivityStatus::Draft->value => 'Borrador',
                                    ActivityStatus::Published->value => 'Publicada',
                                    ActivityStatus::Cancelled->value => 'Cancelada',
                                ];

                                if (
                                    $record !== null
                                    && (
                                        $record->reservations()->exists()
                                        || $record->tickets()->exists()
                                    )
                                ) {
                                    $options[ActivityStatus::Archived->value] =
                                        'Archivada';
                                }

                                return $options;
                            })
                            ->default(ActivityStatus::Draft->value)
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Datos')
                    ->schema([
                        FileUpload::make('image')
                            ->label('Cartel')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('2:3')
                            ->disk('public')
                            ->directory('imagenes/entidades/carteles')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->saveUploadedFileUsing(
                                function (
                                    TemporaryUploadedFile $file,
                                ): string {
                                    $path = $file->store(
                                        'imagenes/entidades/carteles',
                                        'public',
                                    );

                                    if (
                                        ! is_string($path)
                                        || $path === ''
                                        || ! Storage::disk('public')->exists($path)
                                    ) {
                                        Log::error(
                                            'No se ha podido almacenar el cartel de una actividad.',
                                            [
                                                'directory' => 'imagenes/entidades/carteles',
                                                'original_name' => $file->getClientOriginalName(),
                                            ],
                                        );

                                        throw new RuntimeException(
                                            'No se ha podido guardar físicamente el cartel. Comprueba los permisos del almacenamiento.',
                                        );
                                    }

                                    return $path;
                                },
                            )
                            ->deleteUploadedFileUsing(
                                static function (string $file): void {
                                    // La eliminación se gestiona desde ActivityService.
                                },
                            )
                            ->columnSpanFull(),

                        Textarea::make('short_description_es')
                            ->label('Descripción corta')
                            ->rows(3)
                            ->maxLength(500),

                        Textarea::make('description_es')
                            ->label('Descripción')
                            ->rows(6),

                        TextInput::make('performer')
                            ->label('Artista / intérprete')
                            ->maxLength(255),

                        TextInput::make('publication_url')
                            ->label('URL de publicación')
                            ->url()
                            ->maxLength(500),
                    ])
                    ->columns(2),
            ]);
    }
}
