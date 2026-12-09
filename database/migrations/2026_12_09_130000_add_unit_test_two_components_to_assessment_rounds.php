<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_plan_rounds', function (Blueprint $table) {
            $table->decimal('notebook_weight', 5, 2)->nullable()->after('weight');
            $table->decimal('oral_weight', 5, 2)->nullable()->after('notebook_weight');
            $table->decimal('written_weight', 5, 2)->nullable()->after('oral_weight');
        });

        DB::statement('ALTER TABLE assessment_plan_rounds ADD CONSTRAINT assessment_round_components CHECK ((notebook_weight IS NULL OR notebook_weight BETWEEN 0 AND 50) AND (oral_weight IS NULL OR oral_weight BETWEEN 0 AND 50) AND (written_weight IS NULL OR written_weight BETWEEN 0 AND 50))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE assessment_plan_rounds DROP CHECK assessment_round_components');
        Schema::table('assessment_plan_rounds', function (Blueprint $table) {
            $table->dropColumn(['notebook_weight', 'oral_weight', 'written_weight']);
        });
    }
};
