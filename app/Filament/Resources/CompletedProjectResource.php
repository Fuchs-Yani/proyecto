<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompletedProjectResource\Pages;
use App\Models\ProjectIdea;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CompletedProjectResource extends Resource
{
    protected static ?string $model = ProjectIdea::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Proyectos terminados';


    protected static ?string $modelLabel = 'proyecto terminado';

    protected static ?string $pluralModelLabel = 'proyectos terminados';

    /**
     * Solo se listan los proyectos cerrados y entregados.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', 'completed')
            ->with(['organizer', 'assignments.student']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('final_image_path')
                    ->label('Imagen')
                    ->disk('public')
                    ->height(48)
                    ->square(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Proyecto')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('organizer.name')
                    ->label('Beneficiario')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('team')
                    ->label('Equipo')
                    ->state(fn (ProjectIdea $record): string => $record->teamMembers()->pluck('name')->implode(', ') ?: 'Sin equipo'),
                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Finalizado')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('completed_at', 'desc')
            ->actions([
                ViewAction::make()->label('Ver entrega'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del proyecto')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')->label('Título')->columnSpanFull(),
                        TextEntry::make('organizer.name')->label('Beneficiario'),
                        TextEntry::make('completed_at')->label('Finalizado el')->dateTime('d/m/Y H:i'),
                        TextEntry::make('description')
                            ->label('Descripción')
                            ->columnSpanFull(),
                        TextEntry::make('team')
                            ->label('Equipo de alumnos')
                            ->state(fn (ProjectIdea $record): string => $record->teamMembers()->pluck('name')->implode(', ') ?: 'Sin equipo')
                            ->columnSpanFull(),
                        TextEntry::make('repository_url')
                            ->label('Repositorio')
                            ->url(fn (?string $state): ?string => filled($state) ? $state : null)
                            ->openUrlInNewTab()
                            ->placeholder('Sin repositorio informado')
                            ->columnSpanFull(),
                    ]),
                Section::make('Imagen del sistema terminado')
                    ->schema([
                        ImageEntry::make('final_image_path')
                            ->label('')
                            ->disk('public')
                            ->imageHeight(420)
                            ->extraImgAttributes(['class' => 'w-full object-contain rounded-xl'])
                            ->placeholder('El proyecto no tiene imagen final cargada.'),
                    ]),
                Section::make('Documentación')
                    ->columns(2)
                    ->schema([
                        ViewEntry::make('requirements_pdf_path')
                            ->label('Documento de requerimientos')
                            ->view('filament.infolists.pdf-viewer')
                            ->viewData(fn (ProjectIdea $record): array => [
                                'url' => filled($record->requirements_pdf_path)
                                    ? Storage::disk('public')->url($record->requirements_pdf_path)
                                    : null,
                                'title' => 'Documento de requerimientos',
                            ]),
                        ViewEntry::make('tests_pdf_path')
                            ->label('Informe de pruebas')
                            ->view('filament.infolists.pdf-viewer')
                            ->viewData(fn (ProjectIdea $record): array => [
                                'url' => filled($record->tests_pdf_path)
                                    ? Storage::disk('public')->url($record->tests_pdf_path)
                                    : null,
                                'title' => 'Informe de pruebas',
                            ]),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompletedProjects::route('/'),
            'view' => Pages\ViewCompletedProject::route('/{record}'),
        ];
    }
}
