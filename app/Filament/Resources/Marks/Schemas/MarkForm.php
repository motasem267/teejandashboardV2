<?php

namespace App\Filament\Resources\Marks\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use App\Models\student;
use App\Models\grade;
use App\Models\GradeSubject;
use App\Models\SubjectFullMark;
use Closure;

class MarkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                // الصف - عرض كامل
                Select::make('grade_id')
                    ->label('الصف')
                    ->options(grade::all()->pluck('name', 'id'))
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->default(fn () => session('last_mark_data.grade_id'))
                    ->afterStateUpdated(function ($state, callable $set) {
                        $set('student_id', null);
                        $set('subject_id', null);
                    })
                    ->helperText('اختر الصف أولاً لعرض الطلاب والمواد المرتبطة به')
                    ->columnSpan(2),
                
                // الفترة الدراسية - نصف عرض
                Select::make('AcademicPeriodID')
                    ->label('الفترة الدراسية')
                    ->relationship('academicPeriod', 'PeriodName')
                    ->required()
                    ->preload()
                    ->default(fn () => session('last_mark_data.AcademicPeriodID'))
                    ->native(false)
                    ->columnSpan(1),
                
                // السنة الدراسية - نصف عرض
                Select::make('academic_year_id')
                    ->label('السنة الدراسية')
                    ->relationship('academicYear', 'year_label')
                    ->required()
                    ->default(fn () => session('last_mark_data.academic_year_id'))
                    ->preload()
                    ->columnSpan(1),
                
                // المادة - عرض كامل
                Select::make('subject_id')
                    ->label('المادة')
                    ->options(function (callable $get) {
                        $gradeId = $get('grade_id');
                        if (!$gradeId) {
                            return [];
                        }
                        
                        // جلب المواد المرتبطة بالصف الدراسي
                        $gradeSubjects = GradeSubject::where('gradeID', $gradeId)
                            ->with('subject')
                            ->get();
                        
                        return $gradeSubjects->pluck('subject.name', 'subject.id');
                    })
                    ->required()
                    ->searchable()
                    ->preload()
                    ->default(fn () => session('last_mark_data.subject_id'))
                    ->disabled(fn (callable $get) => !$get('grade_id'))
                    ->columnSpan(2),
                
                // اسم الطالب - نصف عرض (قبل الأخير)
                Select::make('student_id')
                    ->label('الطالب')
                    ->options(function (callable $get) {
                        $gradeId = $get('grade_id');
                        if (!$gradeId) {
                            return [];
                        }
                        
                        return student::where('grade_id', $gradeId)
                            ->orderBy('full_name')
                            ->pluck('full_name', 'id');
                    })
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->default(fn () => session('last_mark_data.student_id'))
                    ->disabled(fn (callable $get) => !$get('grade_id'))
                    ->columnSpan(1),
                
                // الدرجة - نصف عرض (الأخير - جنب اسم الطالب)
                TextInput::make('student_mark')
                    ->label('درجة الطالب')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->helperText('تأكد من وجود الدرجة الكاملة للمادة والفترة أولاً')
                    ->columnSpan(1)
                    ->rules([
                        function (callable $get) {
                            return function (string $attribute, $value, Closure $fail) use ($get) {
                                $gradeId = $get('grade_id');
                                $subjectId = $get('subject_id');
                                $periodId = $get('AcademicPeriodID');

                                // التحقق من أن جميع الحقول المطلوبة موجودة
                                if (!$gradeId || !$subjectId || !$periodId) {
                                    return;
                                }

                                // البحث عن الدرجة الكاملة للمادة والفترة والصف
                                $fullMarkRecord = SubjectFullMark::query()
                                    ->where('subjectId', $subjectId)
                                    ->where('gradeID', $gradeId)
                                    ->where('academicperiodID', $periodId)
                                    ->first();

                                // إذا لم تكن الدرجة الكاملة موجودة، منع الإدخال
                                if (!$fullMarkRecord) {
                                    $fail('لا يمكن إضافة الدرجة. يجب إضافة الدرجة الكاملة للمادة والفترة المحددة أولاً في قسم "درجات المواد بالفترة".');
                                    return;
                                }

                                // التحقق من أن الدرجة المدخلة لا تتجاوز الدرجة الكاملة
                                if ($value !== null && $value !== '') {
                                    $fullMark = $fullMarkRecord->FullMark;
                                    
                                    if ((float) $value > (float) $fullMark) {
                                        $fail('الدرجة المدخلة (' . $value . ') تتجاوز الدرجة الكاملة للمادة (' . $fullMark . ').');
                                    }
                                }
                            };
                        }
                    ]),
            ]);
    }
}

