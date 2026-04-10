<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_id');
            $table->uuid('tenant_id');
            $table->integer('version_number');
            $table->string('status')->default('pending'); // pending, running, success, failed, timeout
            $table->string('trigger_type')->default('manual'); // manual, schedule, webhook
            $table->uuid('triggered_by')->nullable(); // null kalau otomatis
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->integer('duration_ms')->nullable(); // durasi dalam milidetik
            $table->timestamps();

            $table->foreign('workflow_id')->references('id')->on('workflows')->onDelete('cascade');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');

            // Index untuk query history & dashboard
            $table->index(['tenant_id', 'status']);
            $table->index(['workflow_id', 'created_at']);
            $table->index(['tenant_id', 'created_at']); // untuk health panel 24 jam
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_runs');
    }
};