<?php

namespace App\Filament\Imports;

use App\Models\mark;
use App\Models\student;
use App\Models\subject;
use App\Models\AcademicPeriod;
use App\Models\academic_years;
use App\Models\SubjectFullMark;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

class MarkImporter extends Importer
{
    protected static ?string $model = mark::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('student_national_id')
                ->label('الرقم الوطني للطالب')
                ->requiredMapping()
                ->rules(['required'])
                ->example('1234567890'),
                
            ImportColumn::make('subject_id')
                ->label('رقم المادة')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric'])
                ->example('5'),
                
            ImportColumn::make('AcademicPeriodID')
                ->label('رقم الفترة الدراسية')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric'])
                ->example('2'),
                
            ImportColumn::make('academic_year_id')
                ->label('رقم السنة الدراسية')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric'])
                ->example('1'),
                
            ImportColumn::make('student_mark')
                ->label('الدرجة')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'numeric', 'min:0'])
                ->example('85'),
        ];
    }

    public function resolveRecord(): ?mark
    {
        // البحث عن الطالب بالرقم الوطني
        $student = student::where('national_id', $this->data['student_national_id'])->first();
        
        if (!$student) {
            throw new \Exception('لم يتم العثور على طالب بهذا الرقم الوطني: ' . $this->data['student_national_id']);
        }
        
        // التحقق من وجود المادة
        $subject = subject::find($this->data['subject_id']);
        if (!$subject) {
            throw new \Exception('لم يتم العثور على مادة برقم: ' . $this->data['subject_id']);
        }
        
        // التحقق من وجود الفترة الدراسية
        $academicPeriod = AcademicPeriod::find($this->data['AcademicPeriodID']);
        if (!$academicPeriod) {
            throw new \Exception('لم يتم العثور على فترة دراسية برقم: ' . $this->data['AcademicPeriodID']);
        }
        
        // التحقق من وجود السنة الدراسية
        $academicYear = academic_years::find($this->data['academic_year_id']);
        if (!$academicYear) {
            throw new \Exception('لم يتم العثور على سنة دراسية برقم: ' . $this->data['academic_year_id']);
        }
        
        // التحقق من وجود الدرجة الكاملة
        $fullMark = SubjectFullMark::query()
            ->where('subjectId', $this->data['subject_id'])
            ->where('gradeID', $student->grade_id)
            ->where('academicperiodID', $this->data['AcademicPeriodID'])
            ->first();
            
        if (!$fullMark) {
            throw new \Exception('لا توجد درجة كاملة مسجلة لهذه المادة والفترة. يجب إضافتها أولاً.');
        }
        
        // التحقق من أن الدرجة لا تتجاوز الدرجة الكاملة
        if ($this->data['student_mark'] > $fullMark->FullMark) {
            throw new \Exception('الدرجة المدخلة (' . $this->data['student_mark'] . ') تتجاوز الدرجة الكاملة (' . $fullMark->FullMark . ')');
        }
        
        // إنشاء أو تحديث الدرجة
        return mark::updateOrCreate(
            [
                'student_id' => $student->id,
                'subject_id' => $this->data['subject_id'],
                'AcademicPeriodID' => $this->data['AcademicPeriodID'],
                'academic_year_id' => $this->data['academic_year_id'],
            ],
            [
                'student_mark' => $this->data['student_mark'],
            ]
        );
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'تم استيراد ' . number_format($import->successful_rows) . ' درجة بنجاح.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' فشل استيراد ' . number_format($failedRowsCount) . ' صف.';
        }

        return $body;
    }
}
