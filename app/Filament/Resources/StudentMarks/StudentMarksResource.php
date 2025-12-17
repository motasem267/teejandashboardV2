<?php

namespace App\Filament\Resources\StudentMarks;

use App\Models\mark;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class StudentMarksResource extends Resource
{
    protected static ?string $model = mark::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'درجات الطلاب';
    
    protected static ?string $modelLabel = 'درجات طالب';
    
    protected static ?string $pluralModelLabel = 'درجات الطلاب';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('اسم الطالب')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('student.grade.name')
                    ->label('الصف')
                    ->sortable(),
                    
                TextColumn::make('subject.name')
                    ->label('المادة')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('academicPeriod.PeriodName')
                    ->label('الفترة الدراسية')
                    ->sortable(),
                    
                TextColumn::make('academicYear.year_label')
                    ->label('السنة الدراسية')
                    ->sortable(),
                    
                TextColumn::make('student_mark')
                    ->label('الدرجة')
                    ->sortable()
                    ->badge()
                    ->color('success'),
                    
                TextColumn::make('full_mark')
                    ->label('الدرجة الكلية')
                    ->state(function ($record) {
                        $fullMark = \App\Models\SubjectFullMark::query()
                            ->where('subjectId', $record->subject_id)
                            ->where('gradeID', $record->student->grade_id)
                            ->where('academicperiodID', $record->AcademicPeriodID)
                            ->value('FullMark');
                        
                        return $fullMark ?? '-';
                    })
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                SelectFilter::make('student_id')
                    ->label('الطالب')
                    ->relationship('student', 'full_name')
                    ->searchable()
                    ->preload(),
                    
                SelectFilter::make('grade')
                    ->label('الصف')
                    ->relationship('student.grade', 'name')
                    ->preload(),
                    
                SelectFilter::make('subject_id')
                    ->label('المادة')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload(),
                    
                SelectFilter::make('AcademicPeriodID')
                    ->label('الفترة الدراسية')
                    ->relationship('academicPeriod', 'PeriodName')
                    ->preload(),
                    
                SelectFilter::make('academic_year_id')
                    ->label('السنة الدراسية')
                    ->relationship('academicYear', 'year_label')
                    ->preload(),
            ])
            ->defaultSort('student.full_name', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\StudentMarks\Pages\ListStudentMarks::route('/'),
        ];
    }
    
    public static function canCreate(): bool
    {
        return false;
    }
}
