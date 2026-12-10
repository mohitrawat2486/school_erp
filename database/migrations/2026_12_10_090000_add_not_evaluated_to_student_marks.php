<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_marks', function (Blueprint $table) {
            $table->boolean('is_not_evaluated')->default(false)->after('is_absent');
        });

        DB::statement('ALTER TABLE student_marks DROP CHECK student_marks_submission, ADD CONSTRAINT student_marks_submission CHECK (status = \'DRAFT\' OR (submitted_by IS NOT NULL AND submitted_at IS NOT NULL AND (is_absent = 1 OR is_not_evaluated = 1 OR total_marks IS NOT NULL))), ADD CONSTRAINT student_marks_not_evaluated CHECK (is_not_evaluated = 0 OR (is_absent = 0 AND theory_marks IS NULL AND practical_marks IS NULL AND total_marks IS NULL))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE student_marks DROP CHECK student_marks_submission, DROP CHECK student_marks_not_evaluated, ADD CONSTRAINT student_marks_submission CHECK (status = \'DRAFT\' OR (submitted_by IS NOT NULL AND submitted_at IS NOT NULL AND (is_absent = 1 OR total_marks IS NOT NULL)))');
        Schema::table('student_marks', function (Blueprint $table) {
            $table->dropColumn('is_not_evaluated');
        });
    }
};
