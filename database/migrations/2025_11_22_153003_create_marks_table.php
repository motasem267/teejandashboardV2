<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreginId('student_id')
                  ->constrained('students')
                  ->cascadeOnUpdate()
                ->cascadeOnDelete();


            $table->foreignId('subject_id')
                  ->constrained('subjects')
                  ->cascadeOnUpdate()
                ->cascadeOnDelete();    

            $table->foreignId('academic_year_id')
              ->constrained('academic_years')
              ->restrictOnDelete()
              ->cascadeOnUpdate();

        $table->integer('full_mark');
        $table->integer('student_mark');


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marks');
    }
};
