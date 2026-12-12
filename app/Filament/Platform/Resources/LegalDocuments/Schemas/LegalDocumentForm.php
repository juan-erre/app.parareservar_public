<?php

namespace App\Filament\Platform\Resources\LegalDocuments\Schemas;

use App\Enums\LegalDocumentStatus;
use App\Enums\LegalDocumentType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Models\LegalDocument;
use Closure;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

class LegalDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Documento')
                    ->schema([
                        Select::make('type')
                            ->label('Tipo de documento:')
                            ->options(LegalDocumentType::options())
                            ->required()
                            ->native(false),

                        TextInput::make('title_es')
                            ->label('Título:')
                            ->required()
                            ->maxLength(200),

                        TextInput::make('version')
                            ->label('Versión:')
                            ->required()
                            ->maxLength(50),

                        Select::make('status')
                            ->label('Estado:')
                            ->options([
                                LegalDocumentStatus::Draft->value => 'Borrador',
                                LegalDocumentStatus::Published->value => 'Publicado',
                                LegalDocumentStatus::Archived->value => 'Archivado',
                            ])
                            ->required()
                            ->default(LegalDocumentStatus::Draft->value)
                            ->native(false)
                            ->rules(function (Get $get, ?LegalDocument $record): array {
                                return [
                                    function (
                                        string $attribute,
                                        mixed $value,
                                        Closure $fail,
                                    ) use ($get, $record): void {
  
                                        $type = $get('type');

                                        if (blank($type)) {
                                            return;
                                        }

                                        $query = DB::table('legal_documents')
                                            ->whereNull('entity_id')
                                            ->where('type', $type)
                                            ->where('status', LegalDocumentStatus::Published->value);

                                        if ($record !== null) {
                                            $query->where('id', '!=', $record->getKey());
                                        }

                                        if ($query->exists()) {
                                            $fail(
                                                'Ya existe un documento global publicado de este tipo.',
                                            );
                                        }
                                    },
                                ];
                            }),

                        TextInput::make('url')
                            ->label('URL:')
                            ->url()
                            ->nullable()
                            ->maxLength(500),
                    ])
                    ->columns(2),
            ]);
    }
}
