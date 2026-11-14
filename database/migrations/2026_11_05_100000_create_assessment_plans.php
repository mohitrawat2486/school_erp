<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $fields = ['ut1_max_marks', 'half_yearly_max_marks', 'ut2_max_marks', 'session_theory_max_marks', 'session_practical_max_marks', 'final_theory_max_marks', 'passing_marks'];
        Schema::create('assessment_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('academic_year_id');
            $t->unsignedBigInteger('class_id');
            $t->foreign(['school_id', 'academic_year_id'])->references(['school_id', 'id'])->on('academic_years')->restrictOnDelete();
            $t->foreign(['school_id', 'class_id'])->references(['school_id', 'id'])->on('classes')->restrictOnDelete();
            $t->unsignedTinyInteger('grade_level');
            $t->string('preset', 30)->default('JUNIOR_1_8');
            $t->string('status', 20)->default('DRAFT');
            $t->unsignedInteger('version')->default(1);
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['school_id', 'academic_year_id', 'class_id'], 'assessment_plan_class_year_unique');
            $t->unique(['school_id', 'id']);
            $t->unique(['school_id', 'academic_year_id', 'class_id', 'id'], 'assessment_plan_context_reference');
        });
        Schema::create('assessment_plan_rounds', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id');
            $t->unsignedBigInteger('assessment_plan_id');
            $t->foreign(['school_id', 'assessment_plan_id'])->references(['school_id', 'id'])->on('assessment_plans')->restrictOnDelete();
            $t->string('code', 30);
            $t->string('name', 100);
            $t->unsignedTinyInteger('position');
            $t->decimal('weight', 5, 2);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->timestamps();
            $t->unique(['school_id', 'assessment_plan_id', 'code'], 'assessment_plan_round_unique');
        });
        Schema::create('assessment_plan_subjects', function (Blueprint $t) use ($fields) {
            $t->id();
            foreach (['school_id', 'assessment_plan_id', 'academic_year_id', 'class_id', 'class_subject_id', 'subject_id'] as $field) {
                $t->unsignedBigInteger($field);
            }
            $t->foreign(['school_id', 'academic_year_id', 'class_id', 'assessment_plan_id'], 'assessment_subject_plan_fk')->references(['school_id', 'academic_year_id', 'class_id', 'id'])->on('assessment_plans')->restrictOnDelete();
            $t->foreign(['school_id', 'academic_year_id', 'class_id', 'subject_id', 'class_subject_id'], 'assessment_subject_curriculum_fk')->references(['school_id', 'academic_year_id', 'class_id', 'subject_id', 'id'])->on('class_subjects')->restrictOnDelete();
            $t->string('subject_name');
            foreach ($fields as $field) {
                $t->decimal($field, 6, 2)->nullable();
            }
            $t->timestamps();
            $t->unique(['school_id', 'assessment_plan_id', 'class_subject_id'], 'assessment_plan_subject_unique');
        });
        DB::statement("ALTER TABLE assessment_plans ADD CONSTRAINT assessment_plan_grade CHECK (grade_level BETWEEN 1 AND 8), ADD CONSTRAINT assessment_plan_preset CHECK (preset = 'JUNIOR_1_8'), ADD CONSTRAINT assessment_plan_draft CHECK (status = 'DRAFT'), ADD CONSTRAINT assessment_plan_version CHECK (version >= 1)");
        DB::statement("ALTER TABLE assessment_plan_rounds ADD CONSTRAINT assessment_round_code CHECK (code IN ('ut1','half_yearly','ut2','session_ending')), ADD CONSTRAINT assessment_round_weight CHECK (weight BETWEEN 0 AND 100), ADD CONSTRAINT assessment_round_dates CHECK ((start_date IS NULL AND end_date IS NULL) OR (start_date IS NOT NULL AND end_date IS NOT NULL AND end_date >= start_date))");
        $checks = [];
        foreach ($fields as $field) {
            $checks[] = "($field IS NULL OR $field ".(in_array($field, ['session_practical_max_marks', 'passing_marks'], true) ? '>=' : '>').' 0)';
        }
        DB::statement('ALTER TABLE assessment_plan_subjects ADD CONSTRAINT assessment_subject_marks CHECK ('.implode(' AND ', $checks).'), ADD CONSTRAINT assessment_subject_passing CHECK (passing_marks IS NULL OR passing_marks <= COALESCE(final_theory_max_marks,0) + COALESCE(session_practical_max_marks,0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_plan_subjects');
        Schema::dropIfExists('assessment_plan_rounds');
        Schema::dropIfExists('assessment_plans');
    }
};
