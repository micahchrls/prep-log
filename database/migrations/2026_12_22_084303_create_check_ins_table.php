<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('result', 20);
            $table->json('figures');
            $table->json('reasons');
            // The suggested target. Empty when the result suggests none.
            $table->unsignedSmallInteger('calories')->nullable();
            $table->unsignedSmallInteger('protein')->nullable();
            $table->unsignedSmallInteger('carbs')->nullable();
            $table->unsignedSmallInteger('fat')->nullable();
            $table->timestamps();

            $table->unique(['goal_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('check_ins');
    }
};
