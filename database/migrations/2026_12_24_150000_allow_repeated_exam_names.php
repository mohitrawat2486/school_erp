<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            // Keep the composite exam-term foreign key covered while removing the unique key.
            $table->index(['school_id', 'academic_year_id', 'exam_term_id', 'class_id'], 'exam_term_context_index');
            $table->dropUnique('exam_name_unique');
            $table->index(['school_id', 'academic_year_id', 'class_id', 'name'], 'exam_name_count_index');
        });
    }

    public function down(): void
    {
        $duplicates = DB::table('exams')->select('school_id', 'academic_year_id', 'exam_term_id', 'class_id', 'name')
            ->groupBy('school_id', 'academic_year_id', 'exam_term_id', 'class_id', 'name')->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicates) {
            throw new RuntimeException('Cannot restore exam-name uniqueness while repeated exam names exist.');
        }
        Schema::table('exams', function (Blueprint $table) {
            $table->unique(['school_id', 'academic_year_id', 'exam_term_id', 'class_id', 'name'], 'exam_name_unique');
            $table->dropIndex('exam_name_count_index');
            $table->dropIndex('exam_term_context_index');
        });
    }
};
