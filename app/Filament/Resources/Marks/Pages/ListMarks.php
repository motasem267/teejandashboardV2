<?php

namespace App\Filament\Resources\Marks\Pages;

use App\Filament\Resources\Marks\MarkResource;
use App\Filament\Imports\MarkImporter;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListMarks extends ListRecords
{
    protected static string $resource = MarkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ImportAction::make()
                ->importer(MarkImporter::class)
                ->label('استيراد درجات')
                ->color('success')
                ->icon('heroicon-o-arrow-down-tray')
                ->chunkSize(100),
        ];
    }
}
