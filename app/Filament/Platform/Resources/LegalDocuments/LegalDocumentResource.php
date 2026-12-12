<?php

namespace App\Filament\Platform\Resources\LegalDocuments;

use App\Filament\Platform\Resources\LegalDocuments\Pages\CreateLegalDocument;
use App\Filament\Platform\Resources\LegalDocuments\Pages\EditLegalDocument;
use App\Filament\Platform\Resources\LegalDocuments\Pages\ListLegalDocuments;
use App\Filament\Platform\Resources\LegalDocuments\Pages\ViewLegalDocument;
use App\Filament\Platform\Resources\LegalDocuments\Schemas\LegalDocumentForm;
use App\Filament\Platform\Resources\LegalDocuments\Schemas\LegalDocumentInfolist;
use App\Filament\Platform\Resources\LegalDocuments\Tables\LegalDocumentsTable;
use App\Models\LegalDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LegalDocumentResource extends Resource
{
    protected static ?string $model = LegalDocument::class;

    protected static ?string $recordTitleAttribute = 'title_es';

    protected static ?string $modelLabel = 'Documento legal';

    protected static ?string $pluralModelLabel = 'Documentos legales';

    public static function getBreadcrumb(): string
    {
        return 'Documentos legales';
    }

    protected static UnitEnum|string|null $navigationGroup = 'Legal';

    protected static ?string $navigationLabel = 'Documentos legales globales';

    protected static ?int $navigationSort =50;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    // controlar si un usuario tiene permiso para acceder a un recurso o sección del panel de administración.
    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    //Filtra para que la consulta obtenga únicamente aquellos cuyo campo entity_id tenga valor NULL en la base de datos.
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNull('entity_id');
    }

    public static function form(Schema $schema): Schema
    {
        return LegalDocumentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LegalDocumentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LegalDocumentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalDocuments::route('/'),
            'create' => CreateLegalDocument::route('/create'),
            'view' => ViewLegalDocument::route('/{record}'),
            'edit' => EditLegalDocument::route('/{record}/edit'),
        ];
    }
}