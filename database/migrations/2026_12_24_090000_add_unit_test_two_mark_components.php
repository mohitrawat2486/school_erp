<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MAXIMA = ['notebook_max_marks', 'oral_max_marks', 'written_max_marks'];
    private const MARKS = ['notebook_marks', 'oral_marks', 'written_marks'];
    private const COLUMNS = [
        'exam_subjects' => self::MAXIMA,
        'student_marks' => self::MARKS,
        'student_result_subjects' => [...self::MARKS, ...self::MAXIMA],
    ];

    public function up(): void
    {
        // MySQL commits DDL even if a later step fails before Laravel records the migration.
        foreach (self::COLUMNS as $table => $fields) {
            $missing = array_diff($fields, Schema::getColumnListing($table));
            if ($missing) {
                Schema::table($table, function (Blueprint $blueprint) use ($missing) {
                    foreach ($missing as $field) {
                        $blueprint->decimal($field, 6, 2)->nullable();
                    }
                });
            }
        }

        $this->setChecks(true);

        // Only upgrade unused, linked exams whose original maximum matches the plan.
        DB::statement(<<<'SQL'
            UPDATE exam_subjects s
            JOIN exams e ON e.school_id = s.school_id AND e.id = s.exam_id
            JOIN assessment_plan_exams a ON a.school_id = e.school_id AND a.exam_id = e.id
            JOIN assessment_plan_rounds r ON r.school_id = a.school_id
                AND r.assessment_plan_id = a.assessment_plan_id AND r.code = a.round_code
            SET s.theory_max_marks = NULL, s.notebook_max_marks = r.notebook_weight,
                s.oral_max_marks = r.oral_weight, s.written_max_marks = r.written_weight
            WHERE a.round_code = 'ut2' AND e.status IN ('DRAFT', 'OPEN')
                AND r.notebook_weight + r.oral_weight + r.written_weight = r.weight
                AND s.theory_max_marks = r.weight AND s.practical_max_marks IS NULL
                AND s.notebook_max_marks IS NULL AND s.oral_max_marks IS NULL AND s.written_max_marks IS NULL
                AND NOT EXISTS (SELECT 1 FROM student_marks m WHERE m.exam_id = e.id)
                AND NOT EXISTS (SELECT 1 FROM result_batches b WHERE b.exam_id = e.id)
            SQL);
    }

    private function setChecks(bool $withComponents): void
    {
        $max = 'COALESCE(theory_max_marks,0) + COALESCE(practical_max_marks,0)';
        $total = 'COALESCE(theory_marks,0) + COALESCE(practical_marks,0)';
        $empty = 'theory_marks IS NULL AND practical_marks IS NULL AND total_marks IS NULL';
        if ($withComponents) {
            foreach (self::MAXIMA as $field) {
                $max .= " + COALESCE($field,0)";
            }
            foreach (self::MARKS as $field) {
                $total .= " + COALESCE($field,0)";
                $empty .= " AND $field IS NULL";
            }
        }

        $this->replaceChecks('exam_subjects', [
            'exam_subject_marks_range' => "($max) > 0 AND passing_marks <= ($max)",
            'exam_subject_component_nonnegative' => $withComponents
                ? 'notebook_max_marks >= 0 AND oral_max_marks >= 0 AND written_max_marks >= 0' : null,
        ]);
        $this->replaceChecks('student_marks', [
            'student_marks_total' => "total_marks IS NULL OR total_marks = ($total)",
            'student_marks_absence' => "is_absent = 0 OR ($empty)",
            'student_marks_not_evaluated' => "is_not_evaluated = 0 OR (is_absent = 0 AND $empty)",
            'student_mark_component_nonnegative' => $withComponents
                ? 'notebook_marks >= 0 AND oral_marks >= 0 AND written_marks >= 0' : null,
        ]);
    }

    private function replaceChecks(string $table, array $checks): void
    {
        $existing = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)->where('CONSTRAINT_TYPE', 'CHECK')
            ->pluck('CONSTRAINT_NAME');
        $changes = [];
        foreach ($checks as $name => $condition) {
            if ($existing->contains($name)) {
                $changes[] = "DROP CHECK $name";
            }
            if ($condition !== null) {
                $changes[] = "ADD CONSTRAINT $name CHECK ($condition)";
            }
        }
        DB::statement("ALTER TABLE $table ".implode(', ', $changes));
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $fields) {
            if (DB::table($table)->whereNotNull($fields, 'or')->exists()) {
                throw new RuntimeException('Cannot remove assessment components while their configuration or marks are in use.');
            }
        }
        $this->setChecks(false);
        foreach (self::COLUMNS as $table => $fields) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($fields));
        }
    }
};
