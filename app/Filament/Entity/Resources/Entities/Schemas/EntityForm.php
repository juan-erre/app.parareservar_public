<?php

namespace App\Filament\Entity\Resources\Entities\Schemas;

use App\Enums\Locale;
use App\Support\EntityData;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EntityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        FileUpload::make('logo')
                            ->label('Logo')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('1:1')
                            ->disk('public')
                            ->directory('imagenes/entidades/logos')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->saveUploadedFileUsing(
                                function (
                                    TemporaryUploadedFile $file,
                                ): string {
                                    return $file->store(
                                        'imagenes/entidades/logos',
                                        'public',
                                    );
                                },
                            )
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Contacto')
                    ->schema([
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->nullable()
                            ->rules(EntityData::emailRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(255)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeEmail($state),
                            ),

                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->placeholder('+34 600 000 000')
                            ->maxLength(16)
                            ->nullable()
                            ->rules(EntityData::phoneRules())
                            ->validationMessages(EntityData::messages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizePhone($state),
                            ),

                        TextInput::make('website')
                            ->label('Sitio web')
                            ->maxLength(255)
                            ->nullable()
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeWebsite($state),
                            ),
                    ])
                    ->columns(2),
            ]);
    }
}
