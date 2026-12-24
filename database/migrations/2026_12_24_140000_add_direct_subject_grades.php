<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('exam_subjects', 'grade_scale')) {
            Schema::table('exam_subjects', fn (Blueprint $table) => $table->json('grade_scale')->nullable());
        }
        if (! Schema::hasColumn('student_marks', 'direct_grade')) {
            Schema::table('student_marks', fn (Blueprint $table) => $table->string('direct_grade', 20)->nullable());
        }
        $this->checks(true);
    }

    private function checks(bool $grades): void
    {
        $submitted = 'is_absent = 1 OR is_not_evaluated = 1 OR total_marks IS NOT NULL';
        if ($grades) {
            $submitted .= ' OR direct_grade IS NOT NULL';
        }
        $this->alter('student_marks', [
            'student_marks_submission' => "status = 'DRAFT' OR (submitted_by IS NOT NULL AND submitted_at IS NOT NULL AND ($submitted))",
            'student_marks_direct_grade' => $grades ? 'direct_grade IS NULL OR (CHAR_LENGTH(TRIM(direct_grade)) > 0
                AND is_absent = 0 AND is_not_evaluated = 0 AND total_marks IS NULL AND theory_marks IS NULL
                AND practical_marks IS NULL AND notebook_marks IS NULL AND oral_marks IS NULL AND written_marks IS NULL)' : null,
        ]);

        $columns = ['max_marks' => 'DECIMAL(7,2)', 'obtained_marks' => 'DECIMAL(7,2)', 'percentage' => 'DECIMAL(5,2)',
            'grade' => 'VARCHAR(20)', 'grade_rule_id' => 'BIGINT UNSIGNED', 'grade_min_percentage' => 'DECIMAL(5,2)', 'grade_max_percentage' => 'DECIMAL(5,2)'];
        $changes = [];
        foreach ($columns as $field => $type) {
            $changes[] = "MODIFY $field $type ".($grades ? 'NULL' : 'NOT NULL');
        }
        $numeric = 'max_marks > 0 AND obtained_marks >= 0 AND obtained_marks <= max_marks AND percentage BETWEEN 0 AND 100';
        $this->alter('student_result_subjects', [
            'snapshot_subject_status' => $grades ? "result_status IN ('PASS','FAIL','ABSENT','GRADED')" : "result_status IN ('PASS','FAIL','ABSENT')",
            'snapshot_subject_totals' => $grades ? "(
                max_marks IS NOT NULL AND obtained_marks IS NOT NULL AND percentage IS NOT NULL AND grade IS NOT NULL
                AND grade_rule_id IS NOT NULL AND grade_min_percentage IS NOT NULL AND grade_max_percentage IS NOT NULL
                AND result_status != 'GRADED' AND $numeric
            ) OR (
                max_marks IS NULL AND obtained_marks IS NULL AND percentage IS NULL AND passing_marks IS NULL
                AND theory_marks IS NULL AND practical_marks IS NULL AND notebook_marks IS NULL AND oral_marks IS NULL AND written_marks IS NULL
                AND theory_max_marks IS NULL AND practical_max_marks IS NULL AND notebook_max_marks IS NULL AND oral_max_marks IS NULL AND written_max_marks IS NULL
                AND ((is_absent = 1 AND result_status = 'ABSENT' AND grade IS NULL)
                    OR (is_absent = 0 AND result_status = 'GRADED' AND grade IS NOT NULL AND grade_rule_id IS NOT NULL))
            )" : $numeric,
            'snapshot_absence' => "(is_absent = 0 AND result_status != 'ABSENT') OR (is_absent = 1 AND result_status = 'ABSENT'
                AND theory_marks IS NULL AND practical_marks IS NULL AND (obtained_marks = 0 OR obtained_marks IS NULL))",
        ], $changes);
    }

    private function alter(string $table, array $checks, array $changes = []): void
    {
        $existing = DB::table('information_schema.TABLE_CONSTRAINTS')->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)->where('CONSTRAINT_TYPE', 'CHECK')->pluck('CONSTRAINT_NAME');
        foreach ($checks as $name => $expression) {
            if ($existing->contains($name)) {
                $changes[] = "DROP CHECK $name";
            }
            if ($expression !== null) {
                $changes[] = "ADD CONSTRAINT $name CHECK ($expression)";
            }
        }
        DB::statement("ALTER TABLE $table ".implode(', ', $changes));
    }

    public function down(): void
    {
        if (DB::table('exam_subjects')->whereNotNull('grade_scale')->exists()
            || DB::table('student_marks')->whereNotNull('direct_grade')->exists()
            || DB::table('student_result_subjects')->whereNull('max_marks')->exists()) {
            throw new RuntimeException('Cannot remove subject grading while grades are in use.');
        }
        $this->checks(false);
        Schema::table('student_marks', fn (Blueprint $table) => $table->dropColumn('direct_grade'));
        Schema::table('exam_subjects', fn (Blueprint $table) => $table->dropColumn('grade_scale'));
    }
};
