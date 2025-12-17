<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // حذف البيانات المكررة قبل إضافة الـ constraint
        DB::statement("
            DELETE t1 FROM marks t1
            INNER JOIN marks t2 
            WHERE 
                t1.id > t2.id AND
                t1.student_id = t2.student_id AND
                t1.subject_id = t2.subject_id AND
                t1.AcademicPeriodID = t2.AcademicPeriodID AND
                t1.academic_year_id = t2.academic_year_id
        ");
        
        Schema::table('marks', function (Blueprint $table) {
            // إضافة unique constraint لمنع تكرار الدرجة لنفس الطالب والمادة والفترة والسنة
            $table->unique(['student_id', 'subject_id', 'AcademicPeriodID', 'academic_year_id'], 'unique_student_subject_period_year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->dropUnique('unique_student_subject_period_year');
        });
    }
};
