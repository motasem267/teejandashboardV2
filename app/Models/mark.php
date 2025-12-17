<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class mark extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'student_id',
        'subject_id',
        'academic_year_id',
        'AcademicPeriodID',
        'student_mark',
    ];

    /**
     * Get the validation rules for creating/updating marks.
     */
    public static function validationRules($markId = null): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'subject_id' => 'required|exists:subjects,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'AcademicPeriodID' => 'required|exists:academicperiods,id',
            'student_mark' => 'required|numeric|min:0',
        ];
    }

    /**
     * Check if mark already exists for this combination.
     */
    public static function markExists($studentId, $subjectId, $academicPeriodId, $academicYearId, $excludeId = null): bool
    {
        $query = self::where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->where('AcademicPeriodID', $academicPeriodId)
            ->where('academic_year_id', $academicYearId);
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        return $query->exists();
    }

    /**
     * Get the student that owns the mark.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(student::class);
    }

    /**
     * Get the subject that the mark belongs to.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(subject::class);
    }

    /**
     * Get the academic year that the mark belongs to.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(academic_years::class, 'academic_year_id');
    }

    /**
     * Get the academic period that the mark belongs to.
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'AcademicPeriodID');
    }
}
