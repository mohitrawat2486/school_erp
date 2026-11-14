<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE assessment_plans DROP CHECK assessment_plan_grade, DROP CHECK assessment_plan_preset, DROP CHECK assessment_plan_draft');
        DB::statement("ALTER TABLE assessment_plans ADD CONSTRAINT assessment_plan_scope CHECK ((preset = 'JUNIOR_1_8' AND grade_level BETWEEN 1 AND 8) OR (preset = 'SENIOR_9_12' AND grade_level BETWEEN 9 AND 12)), ADD CONSTRAINT assessment_plan_state CHECK (status = 'DRAFT' OR (status = 'GENERATED' AND preset = 'SENIOR_9_12'))");
        Schema::table('assessment_plans', function (Blueprint $t) {
            $t->timestamp('generated_at')->nullable();
            $t->string('generation_hash', 64)->nullable();
        });
        Schema::create('assessment_plan_exams', function (Blueprint $t) {
            $t->id();
            foreach (['school_id', 'academic_year_id', 'class_id', 'assessment_plan_id', 'exam_id'] as $field) {
                $t->unsignedBigInteger($field);
            }
            $t->string('round_code', 30);
            $t->foreign(['school_id', 'academic_year_id', 'class_id', 'assessment_plan_id'], 'plan_exam_plan_fk')->references(['school_id', 'academic_year_id', 'class_id', 'id'])->on('assessment_plans')->restrictOnDelete();
            $t->foreign(['school_id', 'academic_year_id', 'class_id', 'exam_id'], 'plan_exam_source_fk')->references(['school_id', 'academic_year_id', 'class_id', 'id'])->on('exams')->restrictOnDelete();
            $t->foreign(['school_id', 'assessment_plan_id', 'round_code'], 'plan_exam_round_fk')->references(['school_id', 'assessment_plan_id', 'code'])->on('assessment_plan_rounds')->restrictOnDelete();
            $t->unique(['school_id', 'assessment_plan_id', 'round_code'], 'plan_exam_round_unique');
            $t->unique(['school_id', 'exam_id'], 'plan_exam_source_unique');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        // Senior plans must be retained; reverting is possible only before they are used.
        if (DB::table('assessment_plans')->where('preset', 'SENIOR_9_12')->exists()) {
            throw new RuntimeException('Retain senior assessment plans; this migration cannot be reverted after use.');
        }
        Schema::dropIfExists('assessment_plan_exams');
        Schema::table('assessment_plans', fn (Blueprint $t) => $t->dropColumn(['generated_at', 'generation_hash']));
        DB::statement('ALTER TABLE assessment_plans DROP CHECK assessment_plan_scope, DROP CHECK assessment_plan_state');
        DB::statement("ALTER TABLE assessment_plans ADD CONSTRAINT assessment_plan_grade CHECK (grade_level BETWEEN 1 AND 8), ADD CONSTRAINT assessment_plan_preset CHECK (preset = 'JUNIOR_1_8'), ADD CONSTRAINT assessment_plan_draft CHECK (status = 'DRAFT')");
    }
};
