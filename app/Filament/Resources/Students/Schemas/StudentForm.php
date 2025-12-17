<?php

namespace App\Filament\Resources\Students\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('رقم الطالب')
                    ->numeric()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->minValue(1)
                    ->helperText('رقم تعريف الطالب في النظام'),
                    
                TextInput::make('full_name')
                    ->label('الاسم الكامل')
                    ->required()
                    ->maxLength(200),
                    
                TextInput::make('national_id')
                    ->label('الرقم الوطني')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(20),
                    
                Select::make('grade_id')
                    ->label('الصف الدراسي')
                    ->relationship('grade', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
            ]);
    }
}
