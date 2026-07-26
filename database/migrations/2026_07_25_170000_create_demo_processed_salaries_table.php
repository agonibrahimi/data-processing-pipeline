<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Target table for the demo pipeline that exports to the database.
     */
    public function up(): void
    {
        Schema::create('demo_processed_salaries', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->double('salary')->nullable();
            $table->text('skills')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demo_processed_salaries');
    }
};
