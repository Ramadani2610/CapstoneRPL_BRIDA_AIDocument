<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evidences', function (Blueprint $table) {
            $table->dropForeign(['submission_parameter_id']);
            $table->foreign('submission_parameter_id')
                ->references('id')
                ->on('submission_parameters')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('evidences', function (Blueprint $table) {
            $table->dropForeign(['submission_parameter_id']);
            $table->foreign('submission_parameter_id')
                ->references('id')
                ->on('submission_parameters');
        });
    }
};
