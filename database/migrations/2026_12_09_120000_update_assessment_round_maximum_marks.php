<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE assessment_plan_rounds DROP CHECK assessment_round_weight, ADD CONSTRAINT assessment_round_weight CHECK (weight BETWEEN 0 AND 300)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE assessment_plan_rounds DROP CHECK assessment_round_weight, ADD CONSTRAINT assessment_round_weight CHECK (weight BETWEEN 0 AND 100)');
    }
};
