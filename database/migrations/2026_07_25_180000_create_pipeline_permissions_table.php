<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Access rules for pipelines, driven entirely by data:
     * a row grants the given access to one role — or to every role
     * when role_id is NULL ("specified to all").
     */
    public function up(): void
    {
        Schema::create('pipeline_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('access');
            $table->timestamps();

            $table->index(['pipeline_id', 'access']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pipeline_permissions');
    }
};
