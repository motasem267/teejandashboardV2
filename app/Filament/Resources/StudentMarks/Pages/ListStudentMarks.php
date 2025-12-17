<?php

namespace App\Filament\Resources\StudentMarks\Pages;

use App\Filament\Resources\StudentMarks\StudentMarksResource;
use Filament\Resources\Pages\ListRecords;

class ListStudentMarks extends ListRecords
{
    protected static string $resource = StudentMarksResource::class;
    
    protected static ?string $title = 'درجات الطلاب';
    
    protected function getHeaderActions(): array
    {
        return [];
    }
}
