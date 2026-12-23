<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE assessment_plans DROP CHECK assessment_plan_state');
        DB::statement("ALTER TABLE assessment_plans ADD CONSTRAINT assessment_plan_state CHECK (status = 'DRAFT' OR status = 'GENERATED')");
    }

    public function down(): void
    {
        if (DB::table('assessment_plans')->where('preset', 'JUNIOR_1_8')->where('status', 'GENERATED')->exists()) {
            throw new RuntimeException('Generated junior assessment plans must be retained.');
        }

        DB::statement('ALTER TABLE assessment_plans DROP CHECK assessment_plan_state');
        DB::statement("ALTER TABLE assessment_plans ADD CONSTRAINT assessment_plan_state CHECK (status = 'DRAFT' OR (status = 'GENERATED' AND preset = 'SENIOR_9_12'))");
    }
};
