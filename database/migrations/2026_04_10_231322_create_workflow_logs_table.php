<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('run_id');
            $table->string('step_id');
            $table->string('step_type'); // http, script, delay
            $table->string('status'); // pending, running, success, failed
            $table->integer('attempt')->default(1);
            $table->json('output')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->timestamps();

            $table->foreign('run_id')->references('id')->on('workflow_runs')->onDelete('cascade');

            // Index untuk query logs per run
            $table->index(['run_id', 'step_id']);
            $table->index(['run_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_logs');
    }
};