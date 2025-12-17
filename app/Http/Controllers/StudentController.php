<?php

namespace App\Http\Controllers;

use App\Models\student;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StudentController extends Controller
{
    /**
     * Get student data by national ID
     * 
     * @param string $nationalId
     * @return JsonResponse
     */
    public function getStudentData($nationalId, Request $request): JsonResponse
    {
        // البحث عن الطالب بالرقم الوطني
        $student = student::with([
            'grade', 
            'marks.subject', 
            'marks.academicYear',
            'marks.academicPeriod'
        ])
            ->where('national_id', $nationalId)
            ->first();

        // التحقق من وجود الطالب
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'الطالب غير موجود',
            ], 404);
        }

        // الحصول على الفترات الدراسية المتاحة للعرض (IsViewed = 1) للصف الخاص بالطالب
        $viewableAcademicPeriods = \App\Models\AcademicPeriodGrade::where('GradeID', $student->grade_id)
            ->where('IsViewed', 1)
            ->with('academicPeriod')
            ->get();

        // فلترة الدرجات حسب الفترات المتاحة للعرض فقط
        $viewablePeriodIds = $viewableAcademicPeriods->pluck('AcademicPeriodID')->toArray();
        $marks = $student->marks->filter(function ($mark) use ($viewablePeriodIds) {
            return in_array($mark->AcademicPeriodID, $viewablePeriodIds);
        });

        // الحصول على جميع المواد الموجودة
        $allSubjects = $marks->pluck('subject')->unique('id')->sortBy('id')->values();
        
        // الحصول على جميع الفترات المتاحة للعرض ومرتبة
        $periods = $viewableAcademicPeriods->sortBy('AcademicPeriodID')->values();

        // بناء الجدول الديناميكي
        $tableData = [];
        
        foreach ($allSubjects as $subject) {
            $subjectRow = [
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'periods' => []
            ];
            
            foreach ($periods as $period) {
                // البحث عن الدرجة لهذه المادة في هذه الفترة
                $mark = $marks->first(function ($m) use ($subject, $period) {
                    return $m->subject_id == $subject->id && $m->AcademicPeriodID == $period->AcademicPeriodID;
                });
                
                // الحصول على الدرجة الكاملة من جدول subject_fullmarks
                $fullMarkRecord = \App\Models\SubjectFullMark::where('academicperiodID', $period->AcademicPeriodID)
                    ->where('subjectId', $subject->id)
                    ->where('gradeID', $student->grade_id)
                    ->first();
                
                $fullMark = $fullMarkRecord ? $fullMarkRecord->FullMark : null;
                
                if ($mark && $fullMark) {
                    $subjectRow['periods'][] = [
                        'period_id' => $period->AcademicPeriodID,
                        'period_name' => $period->academicPeriod->PeriodName,
                        'full_mark' => $fullMark,
                        'student_mark' => $mark->student_mark,
                    ];
                } else {
                    $subjectRow['periods'][] = [
                        'period_id' => $period->AcademicPeriodID,
                        'period_name' => $period->academicPeriod->PeriodName,
                        'full_mark' => $fullMark,
                        'student_mark' => $mark ? $mark->student_mark : null,
                    ];
                }
            }
            
            $tableData[] = $subjectRow;
        }

        // حساب الإجمالي لكل فترة
        $periodTotals = [];
        foreach ($periods as $period) {
            $periodMarks = $marks->filter(function ($m) use ($period) {
                return $m->AcademicPeriodID == $period->AcademicPeriodID;
            });
            
            $totalStudentMarks = 0;
            $totalFullMarks = 0;
            
            foreach ($periodMarks as $mark) {
                $fullMarkRecord = \App\Models\SubjectFullMark::where('academicperiodID', $period->AcademicPeriodID)
                    ->where('subjectId', $mark->subject_id)
                    ->where('gradeID', $student->grade_id)
                    ->first();
                
                if ($fullMarkRecord) {
                    $totalFullMarks += $fullMarkRecord->FullMark;
                    $totalStudentMarks += $mark->student_mark;
                }
            }
            
            $periodTotals[] = [
                'period_id' => $period->AcademicPeriodID,
                'period_name' => $period->academicPeriod->PeriodName,
                'total_student_marks' => $totalStudentMarks,
                'total_full_marks' => $totalFullMarks,
            ];
        }

        // إرجاع البيانات بتنسيق ديناميكي
        return response()->json([
            'success' => true,
            'data' => [
                'student_id' => $student->id,
                'full_name' => $student->full_name,
                'national_id' => $student->national_id,
                'academic_year' => $marks->first()->academicYear->year_label ?? null,
                'grade' => [
                    'id' => $student->grade->id,
                    'name' => $student->grade->name,
                ],
                'periods' => $periods->map(function ($period) {
                    return [
                        'id' => $period->AcademicPeriodID,
                        'name' => $period->academicPeriod->PeriodName,
                    ];
                })->values(),
                'subjects' => $tableData,
                'totals' => $periodTotals,
            ],
        ], 200);
    }

    /**
     * Get all students
     * 
     * @return JsonResponse
     */
    public function getAllStudents(): JsonResponse
    {
        $students = student::with('grade')->get();

        return response()->json([
            'success' => true,
            'data' => $students->map(function ($student) {
                return [
                    'student_id' => $student->id,
                    'full_name' => $student->full_name,
                    'national_id' => $student->national_id,
                    'grade' => [
                        'id' => $student->grade->id,
                        'name' => $student->grade->name,
                    ],
                ];
            }),
        ], 200);
    }

    /**
     * Get student data by ID
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function getStudentById($id, Request $request): JsonResponse
    {
        $student = student::with(['grade', 'marks.subject', 'marks.academicYear'])
            ->find($id);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'الطالب غير موجود',
            ], 404);
        }

        // فلترة الدرجات حسب السنة الدراسية إذا تم تحديدها
        $academicYearId = $request->query('academic_year_id');
        $marks = $student->marks;
        
        if ($academicYearId) {
            $marks = $marks->where('academic_year_id', $academicYearId);
        }

        // تجميع الدرجات حسب السنة الدراسية
        $marksByYear = $marks->groupBy('academic_year_id')->map(function ($yearMarks) {
            return [
                'academic_year' => $yearMarks->first()->academicYear->year_label,
                'academic_year_id' => $yearMarks->first()->academic_year_id,
                'subjects' => $yearMarks->map(function ($mark) {
                    return [
                        'subject_id' => $mark->subject_id,
                        'subject_name' => $mark->subject->name,
                        'full_mark' => $mark->subject->full_mark,
                        'student_mark' => $mark->student_mark,
                        'percentage' => round(($mark->student_mark / $mark->subject->full_mark) * 100, 2),
                    ];
                })->values(),
                'total_marks' => $yearMarks->sum('student_mark'),
                'total_full_marks' => $yearMarks->sum(function ($mark) {
                    return $mark->subject->full_mark;
                }),
                'overall_percentage' => round(
                    ($yearMarks->sum('student_mark') / $yearMarks->sum(function ($mark) {
                        return $mark->subject->full_mark;
                    })) * 100,
                    2
                ),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'student_id' => $student->id,
                'full_name' => $student->full_name,
                'national_id' => $student->national_id,
                'grade' => [
                    'id' => $student->grade->id,
                    'name' => $student->grade->name,
                ],
                'marks_by_year' => $marksByYear,
            ],
        ], 200);
    }
}
